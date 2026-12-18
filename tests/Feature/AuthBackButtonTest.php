<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pressing Back after logging out must not show the logged-in app, and
 * pressing Back to the login page while logged in must not show the form.
 */
class AuthBackButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_are_never_stored_by_the_browser(): void
    {
        $user = User::factory()->create(['username' => 'cache_check']);

        foreach (['/home', '/teams', '/leagues'] as $url) {
            $cacheControl = $this->actingAs($user)->get($url)->assertOk()->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl, $url);
        }

        $this->app['auth']->forgetGuards();
        $this->assertStringContainsString('no-store', $this->get('/login')->headers->get('Cache-Control'));
    }

    public function test_logged_in_user_is_sent_from_login_and_register_to_home(): void
    {
        $user = User::factory()->create(['username' => 'already_in']);

        $this->actingAs($user)->get('/')->assertRedirect('/home');
        $this->actingAs($user)->get('/login')->assertRedirect('/home');
        $this->actingAs($user)->get('/register')->assertRedirect('/home');
    }

    public function test_after_logout_the_app_requires_login_again(): void
    {
        $user = User::factory()->create(['username' => 'leaving', 'password' => bcrypt('secret-pass')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // What "Back" re-requests now: the server sends the user to the login page.
        $this->get('/home')->assertRedirect('/login');
        $this->get('/teams')->assertRedirect('/login');
    }

    public function test_layouts_reload_pages_restored_from_the_back_forward_cache(): void
    {
        $user = User::factory()->create(['username' => 'bfcache']);

        $this->actingAs($user)->get('/home')->assertSee('event.persisted', false);
        $this->app['auth']->forgetGuards();
        $this->get('/login')->assertSee('event.persisted', false);
        $this->get('/register')->assertSee('event.persisted', false);
    }
}
