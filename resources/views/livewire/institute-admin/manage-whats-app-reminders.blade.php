<div>
    @if (session('reminder_status')) <div class="alert alert-success" role="status">{{ session('reminder_status') }}</div> @endif
    @if (session('reminder_error')) <div class="alert alert-warning" role="alert">{{ session('reminder_error') }}</div> @endif
    @if (! $senderReady) <div class="alert alert-warning">The platform WhatsApp sender is disabled or not configured. Contact the platform administrator.</div> @endif
    <x-card title="Approved template references" id="message-templates" class="mb-4 sidebar-anchor">
        <p class="small text-muted-portal">Create and obtain approval for templates in Meta first. The body must have exactly four positional text parameters: student name, institute name, outstanding amount with currency, and due date. This page does not submit templates to Meta or verify approval. The platform allowlist controls which references can be added.</p>
        <p class="small text-muted-portal">Allowed name:language pairs: {{ $allowedTemplates ? implode(', ', $allowedTemplates) : 'None configured' }}.</p>
        <form wire:submit="addTemplate">
            <div class="row">
                <div class="col-md-5"><x-form-input name="template_name" label="Meta template name" wire:model="template_name" maxlength="128" placeholder="fee_reminder" required /></div>
                <div class="col-md-4"><x-form-input name="language" label="Language code" wire:model="language" maxlength="20" placeholder="en_US" required /></div>
                <div class="col-md-3 d-flex align-items-center mb-3"><button class="btn btn-outline-primary" type="submit" wire:loading.attr="disabled">Add reference</button></div>
            </div>
        </form>
        <x-table><thead><tr><th scope="col">Name</th><th scope="col">Language</th><th scope="col">Action</th></tr></thead><tbody>
            @forelse ($templates as $template)
                <tr wire:key="whatsapp-template-{{ $template->id }}"><td>{{ $template->name }}</td><td>{{ $template->language }}</td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteTemplate({{ $template->id }})" wire:confirm="Delete this template reference?">Delete</button></td></tr>
            @empty <tr><td colspan="3" class="text-muted-portal">No template references yet.</td></tr> @endforelse
        </tbody></x-table>
    </x-card>
    <x-card title="Due-date schedule" id="reminder-schedule" class="mb-4 sidebar-anchor">
        <p class="small text-muted-portal">At most one attempt per outstanding fee on its due date, at or after the selected hour in {{ $timezone }}. Only recipients with recorded WhatsApp consent are eligible. No automatic retries.@if($dailyLimit) Platform limit: {{ $dailyLimit }} attempts per institute per local day.@endif</p>
        <form wire:submit="saveSettings">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold small" for="selected_template_id">Approved template</label>
                    <select id="selected_template_id" class="form-select @error('selected_template_id') is-invalid @enderror" wire:model="selected_template_id">
                        <option value="">Select a template</option>@foreach ($templates as $template)<option value="{{ $template->id }}">{{ $template->name }} ({{ $template->language }})</option>@endforeach
                    </select>
                    @error('selected_template_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <x-form-input name="hour" label="Local hour (0–23)" type="number" wire:model="hour" min="0" max="23" required />
                </div>
                <div class="col-12 mb-3">
                    <div class="form-check">
                        <input id="reminders_enabled" type="checkbox" class="form-check-input @error('enabled') is-invalid @enderror" wire:model="enabled">
                        <label class="form-check-label" for="reminders_enabled">Enable scheduled reminders</label>
                        @error('enabled') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Save schedule</button>
        </form>
    </x-card>
    <x-card title="Reminder history">
        <p class="small text-muted-portal">Accepted means Meta accepted the API request, not that the message was delivered or read. Unknown outcomes are not retried automatically.</p>
        <x-table><thead><tr><th scope="col">Created</th><th scope="col">Student / fee</th><th scope="col">Template</th><th scope="col">Recipient</th><th scope="col">Status / outcome</th></tr></thead><tbody>
            @forelse ($reminders as $reminder)
                <tr wire:key="whatsapp-reminder-{{ $reminder->id }}">
                    <td>{{ $reminder->created_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}</td>
                    <td>{{ $reminder->studentFee->student->name }} @if($reminder->studentFee->student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif<br><small>{{ $reminder->studentFee->fee_name }} #{{ $reminder->student_fee_id }}</small></td>
                    <td>{{ $reminder->template->name }} ({{ $reminder->template->language }})</td>
                    <td>{{ $reminder->recipient_last_four ? '•••• '.$reminder->recipient_last_four : '—' }}</td>
                    <td>{{ ucfirst($reminder->status) }}@if($reminder->outcome)<small class="d-block">{{ $reminder->outcome }}</small>@endif
                        @if($reminder->provider_message_id)<small class="d-block text-break">Meta ID: {{ $reminder->provider_message_id }}</small>@endif
                    </td>
                </tr>
            @empty <tr><td colspan="5" class="text-muted-portal py-4">No reminder history yet.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $reminders->links() }}</div>
    </x-card>
</div>
