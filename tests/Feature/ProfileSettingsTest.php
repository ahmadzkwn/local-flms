<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * User profiles (view, edit, WhatsApp visibility, player card), Settings
 * (email, password, privacy, delete account) and the uploaded-picture route.
 */
class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make('secret-pass'),
            'district' => 'Gombak',
            'state' => 'Selangor',
        ], $overrides));
    }

    private function profileData(User $user, array $overrides = []): array
    {
        return array_merge([
            '_form' => 'profile',
            'name' => $user->name,
            'username' => $user->username,
            'bio' => $user->bio,
            'district' => $user->district,
            'state' => $user->state,
            'whatsapp_number' => $user->whatsapp_number,
            'instagram_handle' => $user->instagram_handle,
        ], $overrides);
    }

    public function test_profile_page_renders_for_owner_and_visitor(): void
    {
        $owner = $this->member(['name' => 'Kazuha Nakamura', 'username' => 'kazuha', 'bio' => 'Left-footed midfielder.']);
        $visitor = $this->member(['username' => 'visitor']);
        $team = Team::create(['manager_id' => $owner->id, 'name' => 'Seri Gombak FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $player = Player::create(['user_id' => $owner->id, 'full_name' => 'Kazuha Nakamura', 'preferred_position' => 'MID']);
        $team->players()->attach($player->id, ['status' => 'approved', 'jersey_number' => 8]);

        $this->actingAs($owner)->get('/profile')->assertRedirect('/u/kazuha');

        $this->actingAs($owner)->get('/u/kazuha')
            ->assertOk()
            ->assertSee('Kazuha Nakamura')
            ->assertSee('Midfielder · Manager of Seri Gombak FC')
            ->assertSee('Edit profile')
            ->assertSee($player->link_code);

        $this->actingAs($visitor)->get('/u/kazuha')
            ->assertOk()
            ->assertSee('Left-footed midfielder.')
            ->assertDontSee('Edit profile')
            ->assertDontSee($player->link_code);

        $this->actingAs($visitor)->get('/u/nobody-here')->assertNotFound();
    }

    public function test_whatsapp_number_is_only_sent_to_visitors_when_visible(): void
    {
        $owner = $this->member(['username' => 'wa_owner', 'whatsapp_number' => '012-345 6789']);
        $visitor = $this->member(['username' => 'wa_visitor']);

        $this->actingAs($visitor)->get('/u/wa_owner')
            ->assertOk()
            ->assertDontSee('wa.me/60123456789')
            ->assertDontSee('012-345 6789');

        // The owner always sees their own number, with a note that it is hidden
        $this->actingAs($owner)->get('/u/wa_owner')->assertSee('012-345 6789');

        $owner->update(['whatsapp_visible' => true]);

        $this->actingAs($visitor)->get('/u/wa_owner')
            ->assertSee('Chat on WhatsApp')
            ->assertSee('wa.me/60123456789', false);
    }

    public function test_hidden_location_is_not_shown_to_visitors(): void
    {
        $owner = $this->member(['username' => 'loc_owner', 'district' => 'Kajang', 'show_location' => false]);
        $visitor = $this->member(['username' => 'loc_visitor']);

        $this->actingAs($visitor)->get('/u/loc_owner')->assertOk()->assertDontSee('Kajang');
        $this->actingAs($owner)->get('/u/loc_owner')->assertSee('Kajang')->assertSee('Hidden from others');
    }

    public function test_owner_can_edit_profile_with_photos(): void
    {
        Storage::fake('public');
        $user = $this->member(['username' => 'editor', 'whatsapp_number' => '0123456789']);
        Player::create(['user_id' => $user->id, 'full_name' => $user->name]);

        $this->actingAs($user)->put('/profile', $this->profileData($user, [
            'name' => 'New Name',
            'username' => 'New_Handle',
            'bio' => 'Weekend striker.',
            'whatsapp_visible' => '1',
            'instagram_handle' => '@new.handle',
            'avatar' => UploadedFile::fake()->image('me.jpg', 300, 300),
            'cover_photo' => UploadedFile::fake()->image('cover.jpg', 1200, 300),
            'position' => 'FWD',
            'dominant_foot' => 'Left',
            'age' => 24,
        ]))->assertRedirect('/u/new_handle');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new_handle', $user->username);
        $this->assertTrue($user->whatsapp_visible);
        $this->assertSame('new.handle', $user->instagram_handle);
        Storage::disk('public')->assertExists($user->avatar);
        Storage::disk('public')->assertExists($user->cover_photo);
        $this->assertSame('FWD', $user->player->preferred_position);
        $this->assertSame('Left', $user->player->dominant_foot);

        // Replacing a photo deletes the old file; removing clears it
        $oldAvatar = $user->avatar;
        $this->actingAs($user)->put('/profile', $this->profileData($user, [
            'avatar' => UploadedFile::fake()->image('me2.png', 300, 300),
            'remove_cover' => '1',
        ]))->assertRedirect();
        $user->refresh();
        Storage::disk('public')->assertMissing($oldAvatar);
        Storage::disk('public')->assertExists($user->avatar);
        $this->assertNull($user->cover_photo);
    }

    public function test_edit_profile_validation(): void
    {
        $user = $this->member(['username' => 'validator']);
        $this->member(['username' => 'taken']);

        $this->actingAs($user)->from('/u/validator')->put('/profile', $this->profileData($user, ['username' => 'taken']))
            ->assertRedirect('/u/validator')
            ->assertSessionHasErrors('username');

        // Showing the WhatsApp button needs a number
        $this->actingAs($user)->from('/u/validator')->put('/profile', $this->profileData($user, ['whatsapp_visible' => '1', 'whatsapp_number' => '']))
            ->assertSessionHasErrors('whatsapp_number');

        $this->actingAs($user)->from('/u/validator')->put('/profile', $this->profileData($user, ['bio' => str_repeat('a', 201)]))
            ->assertSessionHasErrors('bio');

        $this->assertFalse($user->fresh()->whatsapp_visible);
    }

    public function test_player_card_can_be_created_or_claimed_once(): void
    {
        $user = $this->member(['username' => 'new_player']);

        $this->actingAs($user)->post('/profile/player-card', ['position' => 'GK'])->assertRedirect('/u/new_player');
        $this->assertSame('GK', $user->fresh()->player->preferred_position);

        $this->actingAs($user)->post('/profile/player-card')->assertSessionHas('error');
        $this->assertSame(1, Player::where('user_id', $user->id)->count());

        // Claiming a card made by a manager, with or without the PL- prefix
        $claimer = $this->member(['username' => 'claimer']);
        $manager = $this->member(['username' => 'card_mgr']);
        $team = Team::create(['manager_id' => $manager->id, 'name' => 'Kajang Rovers', 'district' => 'Kajang', 'state' => 'Selangor']);
        $card = Player::create(['full_name' => 'Claimer']);
        $team->players()->attach($card->id, ['status' => 'approved']);

        $this->actingAs($claimer)->post('/profile/player-card/link', ['link_code' => 'PL-WRONG'])->assertSessionHas('error');
        $this->actingAs($claimer)->post('/profile/player-card/link', ['link_code' => strtolower(substr($card->link_code, 3))])
            ->assertSessionHas('success', 'Player card linked: you are now in the Kajang Rovers squad.');
        $this->assertSame($claimer->id, $card->fresh()->user_id);

        // An already-claimed card cannot be taken by someone else
        $other = $this->member(['username' => 'other']);
        $this->actingAs($other)->post('/profile/player-card/link', ['link_code' => $card->link_code])->assertSessionHas('error');
        $this->assertSame($claimer->id, $card->fresh()->user_id);
    }

    public function test_players_near_you_respects_privacy(): void
    {
        $me = $this->member(['username' => 'me_near']);
        $near = $this->member(['username' => 'near_one', 'name' => 'Near Player']);
        $hidden = $this->member(['username' => 'hidden_one', 'name' => 'Hidden Player', 'discoverable' => false]);
        $far = $this->member(['username' => 'far_one', 'name' => 'Far Player', 'state' => 'Johor']);
        foreach ([$near, $hidden, $far] as $user) {
            Player::create(['user_id' => $user->id, 'full_name' => $user->name]);
        }

        $this->actingAs($me)->get('/u/me_near')
            ->assertSee('Near Player')
            ->assertDontSee('Hidden Player')
            ->assertDontSee('Far Player');
    }

    public function test_settings_page_and_email_change(): void
    {
        $user = $this->member(['username' => 'settings_user', 'email' => 'old@example.com']);
        $this->member(['email' => 'used@example.com']);

        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('old@example.com')->assertSee('Privacy');

        $this->actingAs($user)->put('/settings/email', ['email' => 'new@example.com', 'current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('email', 'current_password');
        $this->actingAs($user)->put('/settings/email', ['email' => 'used@example.com', 'current_password' => 'secret-pass'])
            ->assertSessionHasErrorsIn('email', 'email');
        $this->actingAs($user)->put('/settings/email', ['email' => 'New@Example.com', 'current_password' => 'secret-pass'])
            ->assertRedirect('/settings');

        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_password_change(): void
    {
        $user = $this->member(['username' => 'pw_user']);

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'secret-pass', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrorsIn('password', 'password');

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'secret-pass', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect('/settings');

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_privacy_switches(): void
    {
        $user = $this->member(['username' => 'privacy_user']);

        // WhatsApp cannot be shown without a number
        $this->actingAs($user)->put('/settings/privacy', ['whatsapp_visible' => '1', 'show_location' => '1', 'discoverable' => '1'])
            ->assertSessionHasErrorsIn('privacy', 'whatsapp_visible');

        $user->update(['whatsapp_number' => '0123456789']);
        $this->actingAs($user)->put('/settings/privacy', ['whatsapp_visible' => '1'])->assertRedirect('/settings');

        $user->refresh();
        $this->assertTrue($user->whatsapp_visible);
        $this->assertFalse($user->show_location);
        $this->assertFalse($user->discoverable);
    }

    public function test_delete_account_is_blocked_for_managers_and_league_admins(): void
    {
        $manager = $this->member(['username' => 'mgr_delete']);
        Team::create(['manager_id' => $manager->id, 'name' => 'Blocking FC', 'district' => 'Gombak', 'state' => 'Selangor']);

        $this->actingAs($manager)->get('/settings')->assertSee('You manage Blocking FC');
        $this->actingAs($manager)->delete('/settings/account', ['password' => 'secret-pass'])->assertSessionHas('error');
        $this->assertNotNull($manager->fresh());

        $admin = $this->member(['username' => 'league_delete']);
        League::create(['admin_id' => $admin->id, 'name' => 'Blocking League', 'format' => 'round_robin', 'status' => 'open', 'max_teams' => 8, 'venue' => 'Padang Gombak', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->actingAs($admin)->delete('/settings/account', ['password' => 'secret-pass'])->assertSessionHas('error');
        $this->assertNotNull($admin->fresh());
    }

    public function test_delete_account_unlinks_player_card_and_removes_photos(): void
    {
        Storage::fake('public');
        $user = $this->member(['username' => 'leaver', 'avatar' => 'avatars/leaver.jpg']);
        Storage::disk('public')->put('avatars/leaver.jpg', 'x');
        $card = Player::create(['user_id' => $user->id, 'full_name' => 'Leaver']);

        $this->actingAs($user)->delete('/settings/account', ['password' => 'wrong'])->assertSessionHasErrorsIn('delete', 'password');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)->delete('/settings/account', ['password' => 'secret-pass'])->assertRedirect(route('login.form'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertNotNull($card->fresh());
        $this->assertNull($card->fresh()->user_id);
        Storage::disk('public')->assertMissing('avatars/leaver.jpg');
    }

    public function test_uploaded_pictures_are_served_without_the_storage_link(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('crests/badge.png', 'png-bytes');
        Storage::disk('public')->put('secret.txt', 'nope');

        $this->get('/media/crests/badge.png')->assertOk();
        $this->get('/media/crests/missing.png')->assertNotFound();
        $this->get('/media/other/secret.txt')->assertNotFound();
        $this->get('/media/crests/..%2Fsecret.txt')->assertNotFound();
    }
}
