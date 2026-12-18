<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Forgot password flow, login brute-force limit and the local initials avatar.
 */
class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'username' => 'aiman',
            'name' => 'Aiman Hakim',
            'email' => 'aiman@example.test',
        ]);
    }

    private function attemptLogin(string $password)
    {
        return $this->from(route('login.get'))->post(route('login'), [
            'email' => 'aiman@example.test',
            'password' => $password,
        ]);
    }

    // ---------- B3: forgot / reset password ----------

    public function test_login_page_links_to_forgot_password_page(): void
    {
        $this->get(route('login.get'))->assertOk()->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Send Reset Link');
    }

    public function test_reset_link_is_emailed_and_resets_the_password(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'aiman@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => 'aiman@example.test']))
            ->assertOk()
            ->assertSee('value="aiman@example.test"', false);

        $oldRememberToken = $this->user->remember_token;

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'aiman@example.test',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect(route('login.get'))->assertSessionHas('status');

        $this->user->refresh();
        $this->assertTrue(Hash::check('new-secret-123', $this->user->password));
        $this->assertNotSame($oldRememberToken, $this->user->remember_token);

        // The token works once only.
        $this->from(route('password.reset', ['token' => $token]))->post(route('password.update'), [
            'token' => $token,
            'email' => 'aiman@example.test',
            'password' => 'another-pass-1',
            'password_confirmation' => 'another-pass-1',
        ])->assertSessionHasErrors('email');

        $this->get(route('login.get'))->assertDontSee('Your password has been reset');
    }

    public function test_unknown_email_gets_the_same_message_and_no_email_is_sent(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'nobody@example.test'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_reset_with_a_bad_token_or_short_password_is_refused(): void
    {
        $this->from(route('password.reset', ['token' => 'bad']))->post(route('password.update'), [
            'token' => 'bad-token',
            'email' => 'aiman@example.test',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrors('email');

        $token = Password::createToken($this->user);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'aiman@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    public function test_status_message_is_shown_on_the_login_page(): void
    {
        $this->withSession(['status' => 'Your password has been reset. You can log in with your new password.'])
            ->get(route('login.get'))
            ->assertSee('Your password has been reset');
    }

    public function test_logged_in_users_are_sent_home_from_the_reset_pages(): void
    {
        $this->actingAs($this->user)->get(route('password.request'))->assertRedirect('/home');
    }

    // ---------- C1: login rate limit ----------

    public function test_login_is_locked_after_five_wrong_passwords(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin('wrong-password')
                ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);
        }

        // Sixth try is blocked even with the right password.
        $response = $this->attemptLogin('password');
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();

        // After the minute passes the right password works again.
        $this->travel(61)->seconds();
        $this->attemptLogin('password')->assertRedirect('/home');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_successful_login_clears_earlier_failures(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->attemptLogin('wrong-password');
        }

        $this->attemptLogin('password')->assertRedirect('/home');
        $this->post(route('logout'));

        for ($i = 1; $i <= 4; $i++) {
            $this->attemptLogin('wrong-password')
                ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);
        }
    }

    // ---------- C2: initials avatar, no outside avatar service ----------

    public function test_top_bar_shows_initials_instead_of_an_outside_avatar_service(): void
    {
        $this->actingAs($this->user)->get('/home')
            ->assertOk()
            ->assertSee('<span class="avatar-initials" aria-hidden="true">AH</span>', false)
            ->assertDontSee('ui-avatars.com');
    }

    public function test_uploaded_avatar_is_used_when_present(): void
    {
        $this->user->update(['avatar' => 'avatars/aiman.png']);

        $this->actingAs($this->user)->get('/home')
            ->assertOk()
            ->assertSee('storage/avatars/aiman.png')
            ->assertDontSee('avatar-initials" aria-hidden');
    }
}
