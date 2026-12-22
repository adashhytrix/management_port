<?php

namespace Tests\Feature;

use App\Livewire\Documents;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'First Institute', 'slug' => 'first', 'timezone' => 'UTC']);
        $this->other = Institute::create(['name' => 'Other Institute', 'slug' => 'other']);
        $this->admin = $this->user('institute-admin', $this->own);
        $this->staff = $this->user('staff', $this->own);
    }

    private function user(string $role, ?Institute $institute): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->firstOrFail()->id, 'institute_id' => $institute?->id]);
    }

    private function payment(Institute $institute, string $name): FeePayment
    {
        $student = $institute->students()->create(['name' => $name]);
        $structure = $institute->feeStructures()->create(['name' => 'Tuition', 'currency' => 'USD', 'amount_cents' => 10000]);
        $fee = $institute->studentFees()->create([
            'student_id' => $student->id, 'fee_structure_id' => $structure->id, 'created_by' => $this->admin->id,
            'fee_name' => 'Tuition', 'currency' => 'USD', 'amount_cents' => 10000, 'due_on' => '2028-03-01',
            'request_token' => (string) Str::uuid(),
        ]);
        $payment = new FeePayment([
            'created_by' => $this->admin->id, 'amount_cents' => 2500, 'paid_on' => '2028-02-28',
            'method' => 'cash', 'reference' => 'EXAMPLE-1', 'request_token' => (string) Str::uuid(),
        ]);
        $payment->institute_id = $institute->id;
        $fee->payments()->save($payment);

        return $payment;
    }

    public function test_admin_and_staff_can_find_printable_cards_and_download_payment_pdfs(): void
    {
        $payment = $this->payment($this->own, 'Member One');
        $student = $payment->studentFee->student;
        foreach ([$this->admin, $this->staff] as $user) {
            $this->actingAs($user)->get(route('documents.index'))->assertOk()->assertSee('Member One');
            $this->actingAs($user)->get(route('documents.card', $student->id))
                ->assertOk()->assertSee('Member One')->assertSee('First Institute')->assertSee('No photo')
                ->assertSee('rel="icon"', false)->assertSee('brand/favicon.svg', false)
                ->assertHeader('Cache-Control', 'no-store, private');
            $response = $this->actingAs($user)->get(route('documents.receipt', $payment->id))
                ->assertOk()->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'attachment; filename="payment-receipt-'.$payment->id.'.pdf"')
                ->assertHeader('Cache-Control', 'no-store, private');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
        $this->actingAs($this->staff)->get(route('institute-admin.fees'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('institute-admin.students'))->assertForbidden();
    }

    public function test_cards_and_photos_are_tenant_scoped_and_deleted_students_have_no_card(): void
    {
        $path = 'document-test-'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, 'test image');
        try {
            $student = $this->own->students()->create(['name' => 'Photo member', 'photo_path' => $path]);
            $other = $this->other->students()->create(['name' => 'Other member', 'photo_path' => $path]);
            $this->actingAs($this->staff)->get(route('documents.card', $student->id))->assertOk()->assertSee(route('documents.photo', $student->id));
            $this->actingAs($this->staff)->get(route('documents.photo', $student->id))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
            $this->actingAs($this->staff)->get(route('documents.card', $other->id))->assertNotFound();
            $this->actingAs($this->staff)->get(route('documents.photo', $other->id))->assertNotFound();
            $student->delete();
            $this->actingAs($this->staff)->get(route('documents.card', $student->id))->assertNotFound();
            $this->actingAs($this->staff)->get(route('documents.photo', $student->id))->assertNotFound();
        } finally {
            Storage::disk('local')->delete($path);
        }
    }

    public function test_receipts_remain_available_for_deleted_students_and_show_void_status(): void
    {
        $payment = $this->payment($this->own, 'Deleted Member');
        $student = $payment->studentFee->student;
        $student->delete();
        $payment->forceFill(['voided_at' => now(), 'voided_by' => $this->admin->id, 'void_reason' => 'Entry error'])->save();
        $html = view('documents.receipt', ['payment' => $payment->load('creator', 'voider'), 'fee' => $payment->studentFee,
            'student' => $student, 'institute' => $this->own, 'timezone' => 'UTC'])->render();
        $this->assertStringContainsString('VOID - NOT A VALID PAYMENT', $html);
        $this->assertStringContainsString('USD 25.00', $html);
        $this->assertStringContainsString('Entry error', $html);
        $response = $this->actingAs($this->staff)->get(route('documents.receipt', $payment->id))->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame(1, preg_match('/stream\r?\n(.*?)\r?\nendstream/s', $response->getContent(), $stream));
        $content = gzuncompress($stream[1]);
        $this->assertIsString($content);
        $this->assertStringContainsString(mb_convert_encoding('VOID - NOT A VALID PAYMENT', 'UTF-16BE', 'UTF-8'), $content);
        $this->assertStringContainsString(mb_convert_encoding('USD 25.00', 'UTF-16BE', 'UTF-8'), $content);
    }

    public function test_search_and_receipts_are_scoped_to_the_current_institute(): void
    {
        $this->payment($this->own, 'Local Member');
        $other = $this->payment($this->other, 'Other Member');
        Livewire::actingAs($this->staff)->test(Documents::class)
            ->assertSee('Local Member')->assertDontSee('Other Member')
            ->set('search', 'Other')->assertDontSee('Local Member')->assertDontSee('Other Member');
        $this->actingAs($this->staff)->get(route('documents.receipt', $other->id))->assertNotFound();
    }

    public function test_guests_super_admins_and_deactivated_staff_are_denied(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $this->get(route('documents.card', $student->id))->assertRedirect(route('login'));
        $super = $this->user('super-admin', null);
        $this->actingAs($super)->get(route('documents.index'))->assertForbidden();
        $response = $this->actingAs($this->staff)->get(route('documents.index'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $this->staff->update(['is_active' => false]);
        $this->actingAs($this->staff->fresh())->get(route('documents.card', $student->id))->assertForbidden();
        $this->actingAs($this->staff->fresh())->withHeader('X-Livewire', 'true')->postJson('/livewire/update', [
            'components' => [['snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), 'updates' => (object) [], 'calls' => []]],
        ])->assertForbidden();
    }
}
