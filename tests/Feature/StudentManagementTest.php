<?php

namespace Tests\Feature;

use App\Livewire\InstituteAdmin\ManageStudents;
use App\Models\Institute;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    private Institute $institute;

    private Institute $other;

    private User $admin;

    private string $storagePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storagePath = storage_path('framework/testing/student-test-'.bin2hex(random_bytes(12)));
        config([
            'filesystems.disks.local' => ['driver' => 'local', 'root' => $this->storagePath.'/photos', 'throw' => false],
            'filesystems.disks.tmp-for-tests' => ['driver' => 'local', 'root' => $this->storagePath.'/uploads', 'throw' => false],
        ]);
        Storage::purge('local');
        Storage::purge('tmp-for-tests');
        $this->seed(RoleSeeder::class);
        $this->institute = Institute::create(['name' => 'First', 'slug' => 'first']);
        $this->other = Institute::create(['name' => 'Second', 'slug' => 'second']);
        $this->admin = $this->user('institute-admin', $this->institute);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storagePath);
        parent::tearDown();
    }

    private function user(string $role, ?Institute $institute): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute?->id,
        ]);
    }

    public function test_add_student_link_opens_the_creation_form(): void
    {
        $this->actingAs($this->admin)->get(route('institute-admin.students'))
            ->assertOk()->assertDontSee('id="student-form"', false);

        $this->actingAs($this->admin)->get(route('institute-admin.students', ['create' => 1]))
            ->assertOk()->assertSee('id="student-form"', false)->assertSee('Full name')
            ->assertSee('Add Student');
    }

    public function test_admin_can_create_update_and_soft_delete_student_with_private_photo(): void
    {
        $this->actingAs($this->admin)->get(route('institute-admin.students'))->assertOk();
        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->call('create')->set('name', 'Alex Student')->set('date_of_birth', '2010-03-04')
            ->set('email', 'alex@example.test')->set('phone', '555-123')
            ->set('address', 'Example Road')->set('guardian_name', 'Pat Guardian')
            ->set('guardian_relationship', 'Parent')->set('guardian_email', 'pat@example.test')
            ->set('guardian_phone', '555-456')->set('photo', UploadedFile::fake()->image('photo.jpg'))
            ->call('save')->assertHasNoErrors()->assertSee('Alex Student');

        $student = Student::where('name', 'Alex Student')->firstOrFail();
        $this->assertSame($this->institute->id, $student->institute_id);
        $this->assertSame('Pat Guardian', $student->guardian_name);
        $this->assertSame('2010-03-04', $student->date_of_birth->format('Y-m-d'));
        $oldPhoto = $student->photo_path;
        Storage::disk('local')->assertExists($oldPhoto);
        $this->actingAs($this->admin)->get(route('institute-admin.students.photo', $student->id))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->call('edit', $student->id)->set('name', 'Alex Updated')
            ->set('guardian_email', '')->set('photo', UploadedFile::fake()->image('new.png'))
            ->call('save')->assertHasNoErrors();
        $student->refresh();
        $this->assertSame('Alex Updated', $student->name);
        $this->assertNull($student->guardian_email);
        Storage::disk('local')->assertMissing($oldPhoto);
        Storage::disk('local')->assertExists($student->photo_path);

        Livewire::actingAs($this->admin)->test(ManageStudents::class)->call('delete', $student->id)->assertHasNoErrors();
        $this->assertSoftDeleted('students', ['id' => $student->id]);
        Storage::disk('local')->assertExists($student->photo_path);
        $this->actingAs($this->admin)->get(route('institute-admin.students.photo', $student->id))->assertNotFound();
    }

    public function test_photo_can_be_removed_and_invalid_input_is_rejected(): void
    {
        Storage::disk('local')->put('student-photos/current.jpg', 'old');
        $student = $this->institute->students()->create(['name' => 'Existing', 'photo_path' => 'student-photos/current.jpg']);
        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->call('edit', $student->id)->set('removePhoto', true)->call('save')->assertHasNoErrors();
        $this->assertNull($student->fresh()->photo_path);
        Storage::disk('local')->assertMissing('student-photos/current.jpg');

        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->call('create')->set('email', 'invalid')->set('guardian_email', 'invalid')
            ->set('date_of_birth', '2999-01-01')->set('photo', UploadedFile::fake()->create('file.txt', 10, 'text/plain'))
            ->call('save')->assertHasErrors(['name', 'email', 'guardian_email', 'date_of_birth', 'photo']);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_search_pagination_and_tenant_scope(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->institute->students()->create(['name' => sprintf('Student %02d', $i), 'email' => "person{$i}@example.test", 'phone' => "555-{$i}"]);
        }

        $this->other->students()->create(['name' => 'Other Secret', 'email' => 'secret@example.test']);
        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->assertSee('Student 00')->assertDontSee('Student 10')->assertDontSee('Other Secret')
            ->call('nextPage')->assertSee('Student 10')
            ->set('search', 'person3@')->assertSee('Student 03')->assertDontSee('Student 04')
            ->set('search', '555-4')->assertSee('Student 04')->assertDontSee('Student 03')
            ->set('search', 'Student 05')->assertSee('Student 05')
            ->set('search', '%')->assertDontSee('Student 05');
    }

    public function test_student_register_import_is_atomic_and_exportable_as_csv_or_excel(): void
    {
        $valid = UploadedFile::fake()->createWithContent('students.csv', implode("\n", [
            'name,date_of_birth,email,phone,guardian_name',
            'Mira Student,2011-05-12,mira@example.test,555-100,Meera Parent',
            'Noah Student,2010-02-20,noah@example.test,555-200,Nina Parent',
        ]));

        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->set('importFile', $valid)
            ->call('importStudents')
            ->assertHasNoErrors()
            ->assertSee('2 student/member records imported successfully');

        $this->assertDatabaseHas('students', [
            'institute_id' => $this->institute->id,
            'name' => 'Mira Student',
            'email' => 'mira@example.test',
        ]);

        $workbook = new Spreadsheet;
        $workbook->getActiveSheet()
            ->fromArray([['name', 'email'], ['Excel Student', 'excel@example.test']]);
        $excelPath = $this->storagePath.'/excel-students.xlsx';
        (new Xlsx($workbook))->save($excelPath);
        $workbook->disconnectWorksheets();
        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('excel-students.xlsx', file_get_contents($excelPath)))
            ->call('importStudents')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('students', ['name' => 'Excel Student', 'email' => 'excel@example.test']);

        $invalid = UploadedFile::fake()->createWithContent('students.csv', implode("\n", [
            'name,email',
            'Valid Student,valid@example.test',
            'Invalid Student,not-an-email',
        ]));
        Livewire::actingAs($this->admin)->test(ManageStudents::class)
            ->set('importFile', $invalid)
            ->call('importStudents')
            ->assertHasErrors(['importFile']);
        $this->assertDatabaseMissing('students', ['name' => 'Valid Student']);

        foreach (['csv', 'xlsx'] as $format) {
            $response = $this->actingAs($this->admin)
                ->get(route('institute-admin.students.export', ['format' => $format]))
                ->assertOk()
                ->assertDownload("student-register-".now()->format('Y-m-d').".{$format}");
            $file = $response->baseResponse->getFile();
            $rows = IOFactory::load($file->getPathname())->getActiveSheet()->toArray();
            $this->assertSame('name', $rows[0][0]);
            $this->assertContains('Mira Student', array_column($rows, 0));
        }
    }

    public function test_cross_tenant_access_and_other_roles_are_denied(): void
    {
        $student = $this->other->students()->create(['name' => 'Private', 'photo_path' => 'private.jpg']);
        $local = $this->institute->students()->create(['name' => 'Local', 'photo_path' => 'private.jpg']);
        Storage::disk('local')->put('private.jpg', 'secret');
        $this->actingAs($this->admin)->get(route('institute-admin.students.photo', $student->id))->assertNotFound();
        foreach (['edit', 'delete'] as $action) {
            try {
                Livewire::actingAs($this->admin)->test(ManageStudents::class)->call($action, $student->id);
                $this->fail('Cross-tenant access was allowed.');
            } catch (ModelNotFoundException $exception) {
                $this->assertSame(Student::class, $exception->getModel());
            }
        }
        foreach ([$this->user('staff', $this->institute), $this->user('super-admin', null)] as $user) {
            $this->withMiddleware()->withExceptionHandling();
            $this->actingAs($user)->get(route('institute-admin.students'))->assertForbidden();
            $this->actingAs($user)->get(route('institute-admin.students.photo', $local->id))->assertForbidden();
            Livewire::actingAs($user)->test(ManageStudents::class)->assertForbidden();
        }
        $component = Livewire::actingAs($this->admin)->test(ManageStudents::class);
        $this->institute->update(['is_active' => false]);
        $this->actingAs($this->admin->fresh());
        $component->call('create')->assertForbidden();
        $this->withMiddleware()->withExceptionHandling();
        $this->actingAs($this->admin->fresh())->get(route('institute-admin.students'))->assertForbidden();
    }

    public function test_real_livewire_update_is_rejected_after_institute_deactivation(): void
    {
        $response = $this->actingAs($this->admin)->get(route('institute-admin.students'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $snapshot = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        $this->institute->update(['is_active' => false]);

        $this->actingAs($this->admin->fresh())->withHeader('X-Livewire', 'true')
            ->postJson('/livewire/update', [
                'components' => [[
                    'snapshot' => $snapshot,
                    'updates' => (object) [],
                    'calls' => [],
                ]],
            ])->assertForbidden();
    }
}
