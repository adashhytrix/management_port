<?php

namespace Tests\Feature;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword as ResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_smtp_can_require_starttls(): void
    {
        $hadValue = array_key_exists('MAIL_REQUIRE_TLS', $_SERVER);
        $previous = $_SERVER['MAIL_REQUIRE_TLS'] ?? null;
        $_SERVER['MAIL_REQUIRE_TLS'] = 'true';

        try {
            $smtp = (require config_path('mail.php'))['mailers']['smtp'];
            $this->assertTrue($smtp['require_tls']);

            config(['mail.mailers.smtp' => array_replace($smtp, [
                'scheme' => 'smtp',
                'host' => '127.0.0.1',
                'port' => 587,
                'username' => null,
                'password' => null,
                'url' => null,
            ])]);

            $transport = app('mail.manager')->mailer('smtp')->getSymfonyTransport();
            $this->assertInstanceOf(EsmtpTransport::class, $transport);
            $this->assertTrue($transport->isTlsRequired());
        } finally {
            if ($hadValue) {
                $_SERVER['MAIL_REQUIRE_TLS'] = $previous;
            } else {
                unset($_SERVER['MAIL_REQUIRE_TLS']);
            }
        }
    }

    private function user(): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->create(['role_id' => Role::where('slug', 'super-admin')->firstOrFail()->id]);
    }

    public function test_reset_request_sends_a_notification_and_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();
        RateLimiter::clear('password-reset-request:127.0.0.1');
        $user = $this->user();
        $this->get(route('password.request'))->assertOk();

        Livewire::test(ForgotPassword::class)->set('email', $user->email)->call('sendLink')
            ->assertHasNoErrors()->assertSee('If an account exists for this address');
        Notification::assertSentTo($user, ResetNotification::class, function (ResetNotification $notification) use ($user) {
            return str_contains($notification->toMail($user)->actionUrl, '/reset-password/')
                && str_contains($notification->toMail($user)->actionUrl, urlencode($user->email));
        });
        Livewire::test(ForgotPassword::class)->set('email', 'unknown@example.test')->call('sendLink')
            ->assertHasNoErrors()->assertSee('If an account exists for this address');
    }

    public function test_reset_request_is_rate_limited_by_ip(): void
    {
        RateLimiter::clear('password-reset-request:127.0.0.1');
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(ForgotPassword::class)->set('email', 'unknown@example.test')->call('sendLink')->assertHasNoErrors();
        }
        Livewire::test(ForgotPassword::class)->set('email', 'unknown@example.test')->call('sendLink')->assertHasErrors(['email']);
    }

    public function test_valid_reset_token_changes_password_and_cannot_be_reused(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee($user->email);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)->set('password', 'new-secure-password')
            ->set('password_confirmation', 'new-secure-password')->call('resetPassword')
            ->assertHasNoErrors()->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)->set('password', 'another-secure-password')
            ->set('password_confirmation', 'another-secure-password')->call('resetPassword')->assertHasErrors(['email']);
    }

    public function test_invalid_token_and_weak_or_unconfirmed_password_are_rejected(): void
    {
        $user = $this->user();
        Livewire::test(ResetPassword::class, ['token' => 'invalid'])
            ->set('email', $user->email)->set('password', 'short')
            ->set('password_confirmation', 'different')->call('resetPassword')->assertHasErrors(['password']);
        Livewire::test(ResetPassword::class, ['token' => 'invalid'])
            ->set('email', $user->email)->set('password', 'new-secure-password')
            ->set('password_confirmation', 'new-secure-password')->call('resetPassword')->assertHasErrors(['email']);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)->set('password', 'new-secure-password')
            ->set('password_confirmation', 'new-secure-password')->call('resetPassword')->assertHasErrors(['email']);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
