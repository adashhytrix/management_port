<?php

namespace App\Console\Commands;

use App\Models\StudentFee;
use App\Models\WhatsAppReminder;
use App\Models\WhatsAppReminderSetting;
use App\Services\WhatsAppCloud;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendDueWhatsAppReminders extends Command
{
    protected $signature = 'reminders:send-due';

    protected $description = 'Send enabled due-date WhatsApp reminders';

    public function handle(WhatsAppCloud $cloud): int
    {
        if (! $cloud->enabled()) {
            $this->info('WhatsApp sending is disabled.');

            return self::SUCCESS;
        }
        if (! $cloud->configured()) {
            Log::error('WhatsApp sender configuration is incomplete.');
            $this->error('WhatsApp sender configuration is incomplete.');

            return self::FAILURE;
        }
        WhatsAppReminderSetting::query()->where('enabled', true)->with(['institute', 'template'])
            ->orderBy('id')->chunkById(100, function ($settings) use ($cloud) {
                foreach ($settings as $setting) {
                    if (! $setting->institute?->is_active || ! $setting->template
                        || $setting->template->institute_id !== $setting->institute_id) {
                        continue;
                    }
                    $local = CarbonImmutable::now($setting->institute->timezone ?? config('app.timezone'));
                    if ($local->hour < $setting->hour) {
                        continue;
                    }
                    WhatsAppReminder::where('institute_id', $setting->institute_id)->where('status', 'pending')
                        ->orderBy('id')->chunkById(100, function ($pending) use ($cloud) {
                            foreach ($pending as $reminder) {
                                $this->process($reminder, $cloud);
                            }
                        });
                    StudentFee::where('institute_id', $setting->institute_id)
                        ->whereDate('due_on', $local->toDateString())->whereNull('voided_at')
                        ->withSum(['payments as paid_cents' => fn ($q) => $q->whereNull('voided_at')], 'amount_cents')
                        ->orderBy('id')->chunkById(100, function ($fees) use ($setting, $cloud) {
                            foreach ($fees as $fee) {
                                if ($fee->amount_cents - (int) ($fee->paid_cents ?? 0) <= 0) {
                                    continue;
                                }
                                $reminder = $setting->institute->whatsappReminders()->firstOrCreate(
                                    ['student_fee_id' => $fee->id],
                                    ['whatsapp_template_id' => $setting->template->id, 'status' => 'pending'],
                                );
                                $this->process($reminder, $cloud);
                            }
                        });
                }
            });

        return self::SUCCESS;
    }

    private function process(WhatsAppReminder $reminder, WhatsAppCloud $cloud): void
    {
        $claimed = WhatsAppReminder::whereKey($reminder->id)->where('status', 'pending')->update([
            'status' => 'unknown',
            'outcome' => 'Processing interrupted or outcome uncertain; not retried.',
        ]);
        if ($claimed !== 1) {
            return;
        }
        $reminder->refresh();
        $setting = WhatsAppReminderSetting::where('institute_id', $reminder->institute_id)
            ->with(['institute', 'template'])->first();
        $fee = StudentFee::where('institute_id', $reminder->institute_id)->with('student')->find($reminder->student_fee_id);
        $institute = $setting?->institute;
        if (! $cloud->configured() || ! $setting?->enabled || ! $institute?->is_active
            || ! $setting->template || $setting->template->id !== $reminder->whatsapp_template_id
            || $setting->template->institute_id !== $reminder->institute_id
            || ! $cloud->allows($setting->template->name, $setting->template->language) || ! $fee) {
            $this->skip($reminder, 'Reminder settings or institute are no longer eligible.');

            return;
        }
        $local = CarbonImmutable::now($institute->timezone ?? config('app.timezone'));
        if ($fee->due_on->format('Y-m-d') !== $local->toDateString() || $local->hour < $setting->hour || $fee->voided_at) {
            $this->skip($reminder, 'Fee is not eligible at the scheduled local time.');

            return;
        }
        $student = $fee->student;
        if (! $student || $student->institute_id !== $institute->id || $student->trashed()
            || ! $student->whatsapp_opted_in_at || ! is_string($student->whatsapp_number)
            || preg_match('/^\+[1-9]\d{1,14}$/', $student->whatsapp_number) !== 1) {
            $this->skip($reminder, 'Recipient is unavailable or has no valid recorded WhatsApp consent.');

            return;
        }
        $paid = (int) $fee->payments()->whereNull('voided_at')->sum('amount_cents');
        $balance = $fee->amount_cents - $paid;
        if ($balance <= 0) {
            $this->skip($reminder, 'Fee has no outstanding balance.');

            return;
        }
        $reservation = DB::transaction(function () use ($reminder, $student, $fee, $cloud) {
            $current = WhatsAppReminderSetting::where('institute_id', $reminder->institute_id)
                ->with(['institute', 'template'])->lockForUpdate()->first();
            if (! $current?->enabled || ! $current->institute?->is_active || ! $current->template
                || $current->template->id !== $reminder->whatsapp_template_id
                || $current->template->institute_id !== $reminder->institute_id
                || ! $cloud->allows($current->template->name, $current->template->language)) {
                return 'changed';
            }
            $local = CarbonImmutable::now($current->institute->timezone ?? config('app.timezone'));
            if ($fee->due_on->format('Y-m-d') !== $local->toDateString() || $local->hour < $current->hour) {
                return 'changed';
            }
            $count = WhatsAppReminder::where('institute_id', $reminder->institute_id)
                ->where('attempt_local_date', $local->toDateString())->count();
            if ($count >= $cloud->dailyLimit()) {
                $reminder->forceFill(['status' => 'pending', 'outcome' => 'Daily attempt limit reached; awaiting scheduler.'])->save();

                return 'limited';
            }
            $reminder->forceFill([
                'recipient_last_four' => substr($student->whatsapp_number, -4),
                'attempted_at' => now(),
                'attempt_local_date' => $local->toDateString(),
            ])->save();

            return 'ready';
        }, 3);
        if ($reservation === 'changed') {
            $this->skip($reminder, 'Reminder settings changed before sending.');

            return;
        }
        if ($reservation === 'limited') {
            return;
        }
        $result = $cloud->send($student->whatsapp_number, $setting->template->name, $setting->template->language, [
            $this->parameter($student->name),
            $this->parameter($institute->name),
            $fee->currency.' '.Money::format($balance),
            $fee->due_on->format('Y-m-d'),
        ]);
        $reminder->forceFill([
            'status' => $result['status'],
            'provider_message_id' => $result['message_id'],
            'outcome' => $result['outcome'],
        ])->save();
    }

    private function skip(WhatsAppReminder $reminder, string $reason): void
    {
        $reminder->forceFill(['status' => 'skipped', 'outcome' => $reason])->save();
    }

    private function parameter(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
