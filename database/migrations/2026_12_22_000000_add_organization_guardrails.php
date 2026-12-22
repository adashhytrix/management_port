<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'users', 'students', 'courses', 'batches', 'batch_student',
        'membership_plans', 'memberships', 'fee_structures', 'student_fees',
        'fee_payments', 'attendances', 'whatsapp_templates',
        'whatsapp_reminder_settings', 'whatsapp_reminders', 'saas_subscriptions',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                $blueprint->unsignedBigInteger('organization_id')->nullable()->index();
                if ($table === 'users') {
                    $blueprint->index(['organization_id', 'is_active', 'role_id'], 'users_org_access_index');
                }
            });
            DB::table($table)->update(['organization_id' => DB::raw('institute_id')]);
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('search_key')->nullable();
            $table->string('normalized_phone', 40)->nullable();
            $table->index(['organization_id', 'search_key'], 'students_org_search_index');
            $table->index(['organization_id', 'normalized_phone'], 'students_org_phone_index');
            $table->index(['organization_id', 'email'], 'students_org_email_index');
        });
        DB::table('students')->orderBy('id')->chunkById(500, function ($students) {
            foreach ($students as $student) {
                DB::table('students')->where('id', $student->id)->update([
                    'search_key' => mb_strtolower(preg_replace('/\s+/u', ' ', trim($student->name))),
                    'normalized_phone' => preg_replace('/\D+/', '', (string) ($student->phone ?? '')),
                ]);
            }
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id')->nullable()->index();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 120);
            $table->string('entity_type', 180);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at');
            $table->index(['organization_id', 'created_at']);
            $table->index(['organization_id', 'entity_type', 'entity_id']);
        });

        Schema::create('staff_invitations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id')->index();
            $table->string('name');
            $table->string('email');
            $table->char('token_hash', 64)->unique();
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'email', 'expires_at']);
        });

        Schema::create('operational_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id')->index();
            $table->string('event_key')->unique();
            $table->string('event_type', 120);
            $table->string('subject_type', 180);
            $table->unsignedBigInteger('subject_id');
            $table->json('payload');
            $table->timestamp('available_at');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'available_at']);
            $table->index(['delivered_at', 'available_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_events');
        Schema::dropIfExists('staff_invitations');
        Schema::dropIfExists('audit_logs');
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_org_search_index');
            $table->dropIndex('students_org_phone_index');
            $table->dropIndex('students_org_email_index');
            $table->dropColumn(['search_key', 'normalized_phone']);
        });
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if ($table === 'users') {
                    $blueprint->dropIndex('users_org_access_index');
                }
                $blueprint->dropIndex($table.'_organization_id_index');
                $blueprint->dropColumn('organization_id');
            });
        }
    }
};
