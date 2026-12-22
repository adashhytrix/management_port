@php
    $memberLabel = auth()->user()->institute->memberLabel();
    $memberSingular = Str::singular($memberLabel);
@endphp
<div>
    @if (session('student_status')) <div class="alert alert-success" role="status">{{ session('student_status') }}</div> @endif
    @if (session('student_warning')) <div class="alert alert-warning" role="alert">{{ session('student_warning') }}</div> @endif
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
        <button type="button" class="btn btn-outline-secondary" wire:click="$toggle('showImportForm')"><i class="bi bi-file-earmark-arrow-up me-2" aria-hidden="true"></i>Import CSV / Excel</button>
        <a class="btn btn-outline-secondary" href="{{ route('institute-admin.students.export', ['format' => 'xlsx']) }}"><i class="bi bi-file-earmark-excel me-2" aria-hidden="true"></i>Export Excel</a>
        <a class="btn btn-outline-secondary" href="{{ route('institute-admin.students.export', ['format' => 'csv']) }}"><i class="bi bi-download me-2" aria-hidden="true"></i>Export CSV</a>
        <button type="button" class="btn btn-primary" wire:click="create"><i class="bi bi-person-plus me-2" aria-hidden="true"></i>Add {{ Str::lower($memberSingular) }}</button>
    </div>
    <x-card title="Import from your register" class="mb-4" x-show="$wire.showImportForm" x-cloak>
        <p class="text-muted-portal mb-3">Upload a CSV, XLS, or XLSX file. Required column: <code>name</code>. Optional columns: date of birth, email, phone, address, and guardian details. The first row must contain column names.</p>
        <form wire:submit="importStudents">
            <div class="row align-items-end g-3">
                <div class="col-lg-8"><x-form-input name="importFile" label="Register file (up to 5 MB)" type="file" wire:model="importFile" accept=".csv,.xls,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required /></div>
                <div class="col-lg-4"><button class="btn btn-primary w-100" type="submit" wire:loading.attr="disabled" wire:target="importStudents,importFile">Validate &amp; import</button></div>
            </div>
        </form>
        <p class="small text-muted-portal mt-3 mb-0"><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Imports are all-or-nothing: if any row is invalid, no records are added. Export an empty register as a ready-to-use template.</p>
    </x-card>
    @if ($showForm)
        <x-card :title="$editingId ? 'Edit '.Str::lower($memberSingular) : 'Add '.Str::lower($memberSingular)" id="student-form" class="mb-4 sidebar-anchor">
            <form wire:submit="save">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="name" label="Full name" wire:model="name" maxlength="255" required /></div>
                    <div class="col-md-6"><x-form-input name="date_of_birth" label="Date of birth (optional)" type="date" wire:model="date_of_birth" /></div>
                    <div class="col-md-6"><x-form-input name="email" label="Email (optional)" type="email" wire:model="email" maxlength="255" /></div>
                    <div class="col-md-6"><x-form-input name="phone" label="Phone (optional)" type="tel" wire:model="phone" maxlength="40" /></div>
                    <div class="col-md-6"><x-form-input name="whatsapp_number" label="WhatsApp number (optional, e.g. +15551234567)" type="tel" wire:model="whatsapp_number" maxlength="16" /></div>
                    <div class="col-12 mb-3">
                        <div class="form-check">
                            <input id="whatsapp_opt_in" class="form-check-input" type="checkbox" wire:model.live="whatsapp_opt_in">
                            <label class="form-check-label" for="whatsapp_opt_in">Recipient has opted in to WhatsApp fee reminders</label>
                        </div>
                        <div class="small text-muted-portal">Uncheck to revoke. A new number requires new consent. Existing contacts start opted out.</div>
                        @if ($whatsapp_opt_in)
                            <div class="form-check mt-2">
                                <input id="whatsapp_confirm_consent" class="form-check-input" type="checkbox" wire:model="whatsapp_confirm_consent">
                                <label class="form-check-label" for="whatsapp_confirm_consent">I confirm consent for a new opt-in or changed number</label>
                            </div>
                            <div class="mt-2"><x-form-input name="whatsapp_consent_note" label="How consent was obtained" wire:model="whatsapp_consent_note" maxlength="255" /></div>
                        @endif
                    </div>
                    <div class="col-12"><x-form-input name="address" label="Address (optional)" wire:model="address" maxlength="2000" /></div>
                    <div class="col-12"><h2 class="h6 mt-2">Guardian details (optional)</h2></div>
                    <div class="col-md-6"><x-form-input name="guardian_name" label="Guardian name" wire:model="guardian_name" maxlength="255" /></div>
                    <div class="col-md-6"><x-form-input name="guardian_relationship" label="Relationship" wire:model="guardian_relationship" maxlength="100" /></div>
                    <div class="col-md-6"><x-form-input name="guardian_email" label="Guardian email" type="email" wire:model="guardian_email" maxlength="255" /></div>
                    <div class="col-md-6"><x-form-input name="guardian_phone" label="Guardian phone" type="tel" wire:model="guardian_phone" maxlength="40" /></div>
                    <div class="col-12">
                        <x-form-input name="photo" label="Profile photo (optional; JPEG, PNG or WebP, up to 2 MB)" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" />
                        <div wire:loading wire:target="photo" class="small text-muted-portal mb-2">Uploading photo...</div>
                        @if ($editingId)
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="removePhoto" wire:model="removePhoto">
                                <label class="form-check-label" for="removePhoto">Remove current photo (a new upload takes precedence)</label>
                            </div>
                        @endif
                    </div>
                </div>
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="save,photo">Save</button>
                <button class="btn btn-outline-secondary" type="button" wire:click="cancel">Cancel</button>
            </form>
        </x-card>
    @endif
    <x-card :title="$memberLabel">
        <div class="mb-3">
            <label for="student-search" class="form-label fw-semibold small">Search by name, email or phone</label>
            <input id="student-search" type="search" class="form-control" wire:model.live.debounce.300ms="search" maxlength="255">
        </div>
        <x-table>
            <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Guardian</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    <tr wire:key="student-{{ $student->id }}">
                        <td>
                            @if ($student->photo_path)
                                <img src="{{ route('institute-admin.students.photo', $student->id) }}" alt="" width="40" height="40" class="rounded-circle me-2 object-fit-cover">
                            @endif
                            {{ $student->name }}
                        </td>
                        <td>{{ $student->email ?: '—' }}</td>
                        <td>{{ $student->phone ?: '—' }}</td>
                        <td>{{ $student->guardian_name ?: '—' }}</td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.card', $student->id) }}" target="_blank" rel="noopener">ID card</a>
                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $student->id }})">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $student->id }})" wire:confirm="Delete this student/member? The record will be retained for later recovery.">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted-portal py-4">No matching students or members.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $students->links() }}</div>
    </x-card>
</div>
