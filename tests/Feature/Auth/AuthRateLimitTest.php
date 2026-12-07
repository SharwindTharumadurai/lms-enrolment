<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Security regression tests: every credential-handling endpoint must stop
 * accepting attempts after a small burst. Each test asserts the SECURE
 * behaviour, so it fails while the endpoint is unthrottled.
 */
class AuthRateLimitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * H2: POST /register can be used for scripted mass sign-ups.
     */
    public function test_registration_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post('/register', [
                'name' => "Bot {$attempt}",
                'email' => "bot{$attempt}@example.test",
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);
            Auth::guard('web')->logout();
        }

        $this->post('/register', [
            'name' => 'Bot 7',
            'email' => 'bot7@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertTooManyRequests();

        $this->assertDatabaseMissing('users', ['email' => 'bot7@example.test']);
    }

    /**
     * H3: the login limiter is keyed on email|IP, so one IP can try one
     * password against an unlimited number of accounts (password spraying).
     */
    public function test_login_is_rate_limited_per_ip_across_different_emails(): void
    {
        $victim = User::factory()->create();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post('/login', [
                'email' => "someone{$attempt}@example.test",
                'password' => 'Summer2026!',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $victim->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $this->assertTrue(
            $response->getStatusCode() === 429
                || str_starts_with((string) session('errors')?->first('email'), 'Too many'),
            'Expected the 11th login from one IP (new email each time) to be throttled.'
        );
    }

    /**
     * H4: POST /confirm-password lets a hijacked session brute-force the password.
     */
    public function test_password_confirmation_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->actingAs($user)->post('/confirm-password', ['password' => "wrong-{$attempt}"]);
        }

        $this->actingAs($user)
            ->post('/confirm-password', ['password' => 'wrong-7'])
            ->assertTooManyRequests();
    }

    /**
     * H5: PUT /password lets a hijacked session brute-force current_password.
     */
    public function test_password_update_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->actingAs($user)->from('/profile')->put('/password', [
                'current_password' => "wrong-{$attempt}",
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);
        }

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'wrong-7',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertTooManyRequests();
    }

    /**
     * H6: POST /reset-password accepts unlimited token guesses.
     */
    public function test_reset_password_submission_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post('/reset-password', [
                'token' => "bad-token-{$attempt}",
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);
        }

        $this->post('/reset-password', [
            'token' => 'bad-token-7',
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertTooManyRequests();
    }
}
