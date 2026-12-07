<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetEnumerationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A registered and an unregistered email must produce the same response;
     * otherwise POST /forgot-password can be used to enumerate accounts.
     */
    public function test_forgot_password_response_does_not_reveal_whether_email_is_registered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $registeredResponse = $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email]);

        $registeredResponse
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));

        $this->flushSession();

        $unregisteredResponse = $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'nobody-'.$user->email]);

        $unregisteredResponse
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));
    }

    /**
     * Unregistered emails bypass the broker's per-user cooldown, so the route
     * itself must be rate limited (6 per minute per client) to stop bulk enumeration.
     */
    public function test_forgot_password_is_rate_limited_after_six_requests(): void
    {
        Notification::fake();

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->from('/forgot-password')
                ->post('/forgot-password', ['email' => "unknown-{$attempt}@example.com"])
                ->assertRedirect('/forgot-password');
        }

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'unknown-7@example.com'])
            ->assertTooManyRequests();
    }

    /**
     * A repeat request within the broker cooldown must not respond differently
     * for a registered email, otherwise "Please wait before retrying" leaks existence.
     */
    public function test_repeat_request_within_cooldown_does_not_reveal_registered_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors();

        $this->flushSession();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    /**
     * The per-IP limit must not reset when the client spoofs a new X-Forwarded-For value.
     */
    public function test_rate_limit_cannot_be_bypassed_by_rotating_forwarded_for_header(): void
    {
        Notification::fake();

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->withHeader('X-Forwarded-For', "203.0.113.{$attempt}")
                ->from('/forgot-password')
                ->post('/forgot-password', ['email' => "unknown-{$attempt}@example.com"])
                ->assertRedirect('/forgot-password');
        }

        $this->withHeader('X-Forwarded-For', '203.0.113.7')
            ->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'unknown-7@example.com'])
            ->assertTooManyRequests();
    }

    /**
     * JSON clients must get the same response for registered and unregistered emails.
     */
    public function test_json_requests_do_not_reveal_whether_email_is_registered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $registeredResponse = $this->postJson('/forgot-password', ['email' => $user->email]);
        $unregisteredResponse = $this->postJson('/forgot-password', ['email' => 'nobody-'.$user->email]);

        $this->assertSame($registeredResponse->getStatusCode(), $unregisteredResponse->getStatusCode());
        $this->assertSame($registeredResponse->getContent(), $unregisteredResponse->getContent());
    }

    /**
     * Alternate entry point: registration must not confirm that an email already has an account.
     */
    public function test_registration_does_not_reveal_whether_email_is_registered(): void
    {
        $user = User::factory()->create();

        $this->from('/register')
            ->post('/register', [
                'name' => 'Enumerator',
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionDoesntHaveErrors('email');
    }
}
