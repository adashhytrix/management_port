<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Student;
use App\Services\StudentSpreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;
use Throwable;

class ManageStudents extends Component
{
    use WithFileUploads, WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?string $loadedWhatsappNumber = null;

    #[Locked]
    public ?string $loadedWhatsappConsent = null;

    #[Locked]
    public ?string $loadedWhatsappConsentNote = null;

    public bool $showForm = false;

    public bool $showImportForm = false;

    public string $search = '';

    public string $name = '';

    public string $date_of_birth = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $guardian_name = '';

    public string $guardian_relationship = '';

    public string $guardian_email = '';

    public string $guardian_phone = '';

    public string $whatsapp_number = '';

    public bool $whatsapp_opt_in = false;

    public bool $whatsapp_confirm_consent = false;

    public string $whatsapp_consent_note = '';

    public $photo = null;

    public $importFile = null;

    public bool $removePhoto = false;

    public function boot(): void
    {
        Gate::authorize('viewAny', Student::class);
    }

    public function mount(): void
    {
        if (request()->query('create') === '1') {
            $this->create();
        }
    }

    private function studentsQuery(): Builder
    {
        return Student::query()->where('institute_id', auth()->user()->institute_id);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', Student::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $student = $this->studentsQuery()->findOrFail($id);
        Gate::authorize('update', $student);
        $this->resetForm();
        $this->editingId = $student->id;
        foreach (['name', 'email', 'phone', 'address', 'guardian_name', 'guardian_relationship', 'guardian_email', 'guardian_phone'] as $field) {
            $this->$field = $student->$field ?? '';
        }
        $this->date_of_birth = $student->date_of_birth?->format('Y-m-d') ?? '';
        $this->loadedWhatsappNumber = $student->whatsapp_number;
        $this->loadedWhatsappConsent = $student->getRawOriginal('whatsapp_opted_in_at');
        $this->loadedWhatsappConsentNote = $student->whatsapp_consent_note;
        $this->whatsapp_number = $student->whatsapp_number ?? '';
        $this->whatsapp_opt_in = $student->whatsapp_opted_in_at !== null;
        $this->whatsapp_consent_note = $student->whatsapp_consent_note ?? '';
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $student = $this->editingId === null ? null : $this->studentsQuery()->findOrFail($this->editingId);
        Gate::authorize($student ? 'update' : 'create', $student ?? Student::class);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_relationship' => ['nullable', 'string', 'max:100'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+[1-9]\d{1,14}$/'],
            'whatsapp_opt_in' => ['boolean'],
            'whatsapp_confirm_consent' => ['boolean'],
            'whatsapp_consent_note' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        unset($data['photo'], $data['whatsapp_opt_in'], $data['whatsapp_confirm_consent'], $data['whatsapp_consent_note']);
        foreach ($data as $field => $value) {
            if ($field !== 'name' && $value === '') {
                $data[$field] = null;
            }
        }

        $newPhoto = $this->photo?->store('student-photos/'.auth()->user()->institute_id, 'local');
        if ($this->photo && ! $newPhoto) {
            throw new RuntimeException('Unable to store the profile photo.');
        }

        try {
            $oldPhoto = DB::transaction(function () use ($student, $data, $newPhoto) {
                if ($student === null) {
                    $data['photo_path'] = $newPhoto;
                    $newStudent = new Student($data);
                    $newStudent->forceFill($this->consentChanges(null, $data['whatsapp_number']));
                    auth()->user()->institute->students()->save($newStudent);

                    return null;
                }

                $student = $this->studentsQuery()->lockForUpdate()->findOrFail($student->id);
                Gate::authorize('update', $student);
                $consent = $this->consentChanges($student, $data['whatsapp_number']);
                $oldPhoto = $student->photo_path;
                if ($newPhoto || $this->removePhoto) {
                    $data['photo_path'] = $newPhoto;
                }
                $student->fill($data)->forceFill($consent)->save();

                return ($newPhoto || $this->removePhoto) ? $oldPhoto : null;
            });
        } catch (Throwable $exception) {
            if ($newPhoto && ! Storage::disk('local')->delete($newPhoto)) {
                Log::error('Could not remove a profile photo after a failed student save.', ['path' => $newPhoto]);
            }
            throw $exception;
        }

        $cleanupFailed = $oldPhoto && ! Storage::disk('local')->delete($oldPhoto);
        if ($cleanupFailed) {
            Log::error('Could not remove a replaced student profile photo.', ['path' => $oldPhoto]);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('student_status', 'Student/member saved.');
        if ($cleanupFailed) {
            session()->flash('student_warning', 'The previous photo could not be removed from storage. Contact an administrator.');
        }
    }

    public function importStudents(StudentSpreadsheet $spreadsheets): void
    {
        Gate::authorize('create', Student::class);
        $this->validate([
            'importFile' => ['required', 'file', 'extensions:csv,xls,xlsx', 'max:5120'],
        ]);

        $count = $spreadsheets->import(
            $this->importFile->getRealPath(),
            auth()->user()->institute,
            $this->importFile->getClientOriginalExtension()
        );
        $this->importFile = null;
        $this->resetPage();
        $this->resetValidation();
        session()->flash('student_status', "{$count} student/member records imported successfully.");
    }

    private function consentChanges(?Student $student, ?string $number): array
    {
        if ($student && ($student->whatsapp_number !== $this->loadedWhatsappNumber
            || $student->getRawOriginal('whatsapp_opted_in_at') !== $this->loadedWhatsappConsent
            || $student->whatsapp_consent_note !== $this->loadedWhatsappConsentNote)) {
            throw ValidationException::withMessages(['whatsapp_number' => 'WhatsApp consent or number changed. Reload this profile before saving.']);
        }
        if (! $this->whatsapp_opt_in) {
            return ['whatsapp_opted_in_at' => null, 'whatsapp_opted_in_by' => null, 'whatsapp_consent_note' => null];
        }
        if (! $number) {
            throw ValidationException::withMessages(['whatsapp_number' => 'Enter a WhatsApp number before recording consent.']);
        }
        $note = trim($this->whatsapp_consent_note);
        if (mb_strlen($note) < 3) {
            throw ValidationException::withMessages(['whatsapp_consent_note' => 'Describe how consent was obtained (at least three characters).']);
        }
        if ($student && $student->whatsapp_opted_in_at && $student->whatsapp_number === $number) {
            return ['whatsapp_consent_note' => $note];
        }
        if (! $this->whatsapp_confirm_consent) {
            throw ValidationException::withMessages(['whatsapp_consent_note' => 'Confirm consent and describe how it was obtained (at least three characters).']);
        }

        return ['whatsapp_opted_in_at' => now(), 'whatsapp_opted_in_by' => auth()->id(), 'whatsapp_consent_note' => $note];
    }

    public function delete(int $id): void
    {
        $student = $this->studentsQuery()->findOrFail($id);
        Gate::authorize('delete', $student);
        $student->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        $this->resetPage();
        session()->flash('student_status', 'Student/member deleted.');
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId', 'showForm', 'name', 'date_of_birth', 'email', 'phone', 'address',
            'guardian_name', 'guardian_relationship', 'guardian_email', 'guardian_phone', 'photo', 'removePhoto',
            'whatsapp_number', 'whatsapp_opt_in', 'whatsapp_confirm_consent', 'whatsapp_consent_note',
            'loadedWhatsappNumber', 'loadedWhatsappConsent', 'loadedWhatsappConsentNote',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $search = trim($this->search);
        $students = $this->studentsQuery()
            ->when($search !== '', function (Builder $query) use ($search) {
                $name = mb_strtolower(preg_replace('/\s+/u', ' ', $search));
                $name = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $name);
                $phone = preg_replace('/\D+/', '', $search);
                $email = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $query->where(function (Builder $query) use ($name, $phone, $email) {
                    $query->whereRaw("search_key LIKE ? ESCAPE '!'", [$name.'%'])
                        ->orWhereRaw("email LIKE ? ESCAPE '!'", [$email.'%']);
                    if (strlen($phone) >= 3) {
                        $query->orWhere('normalized_phone', 'like', $phone.'%');
                    }
                });
            })
            ->orderBy('name')->orderBy('id')->paginate(10);

        return view('livewire.institute-admin.manage-students', ['students' => $students]);
    }
}
