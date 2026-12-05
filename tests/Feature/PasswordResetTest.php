<?php

namespace Tests\Feature;

use App\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    private function requestToken($user): string
    {
        $token = '';
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        return $token;
    }

    private function reset($user, string $token, string $password)
    {
        return $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    public function test_the_full_reset_flow_changes_the_password_once(): void
    {
        Notification::fake();
        $user = $this->user('customer', ['password' => 'old-password-1']);
        $token = $this->requestToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();
        $this->reset($user, $token, 'new-password-1')->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-1', $user->refresh()->password));
        $this->post('/login', ['email' => $user->email, 'password' => 'old-password-1'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'new-password-1']);
        $this->assertAuthenticatedAs($user);
        auth()->logout();

        // The same link a second time.
        $this->reset($user, $token, 'third-password-1')->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-password-1', $user->refresh()->password));
    }

    public function test_expired_and_forged_tokens_are_rejected(): void
    {
        Notification::fake();
        $user = $this->user('customer', ['password' => 'old-password-1']);
        $token = $this->requestToken($user);

        $this->reset($user, 'forged-token', 'new-password-1')->assertSessionHasErrors('email');

        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(61)]);
        $this->reset($user, $token, 'new-password-1')->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-password-1', $user->refresh()->password));
    }

    public function test_unknown_addresses_get_the_same_answer_and_no_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertSessionHas('status');

        Notification::assertNothingSent();

        // Submitting the form for an unknown address must not reveal that it is unknown.
        $this->post('/reset-password', [
            'token' => 'x', 'email' => 'nobody@example.test',
            'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);
    }

    public function test_a_mail_outage_does_not_reveal_that_the_account_exists(): void
    {
        Password::shouldReceive('sendResetLink')->once()->andThrow(new RuntimeException('smtp down'));

        $this->post('/forgot-password', ['email' => 'someone@example.test'])
            ->assertSessionHas('status', __('account.auth.reset_sent'));
    }

    public function test_the_email_follows_the_customers_language(): void
    {
        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
            $user = $this->user('customer', ['locale' => $locale]);
            app()->setLocale($user->preferredLocale());
            $mail = (new ResetPassword('abc'))->toMail($user);
            $html = view($mail->view, $mail->viewData)->render();

            $this->assertSame(__('account.mail.reset_subject', locale: $locale), $mail->subject);
            $this->assertStringContainsString('dir="'.$direction.'"', $html);
            $this->assertStringContainsString(__('account.mail.reset_button', locale: $locale), $html);
        }
    }
}
