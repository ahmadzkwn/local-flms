<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Team profile page: visitor and manager views, WhatsApp switch, join requests,
 * and the new team settings (cover photo, about, home ground).
 */
class TeamProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $visitor;
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->create(['username' => 'team_mgr', 'name' => 'Mina Myoi']);
        $this->visitor = User::factory()->create(['username' => 'team_visitor']);
        $this->team = Team::create([
            'manager_id' => $this->manager->id, 'name' => 'Gombak United FC', 'district' => 'Gombak', 'state' => 'Selangor',
            'kit_colors' => 'Green / White', 'home_venue' => 'Padang Astaka Gombak', 'whatsapp_number' => '011-2233 4455',
            'about' => 'Sunday-league side from Gombak.',
        ]);
    }

    private function teamSettings(array $overrides = []): array
    {
        return array_merge([
            'name' => $this->team->name, 'district' => 'Gombak', 'state' => 'Selangor',
            'whatsapp_number' => '011-2233 4455', 'open_for_friendlies' => '1',
        ], $overrides);
    }

    public function test_visitor_view(): void
    {
        $linked = User::factory()->create(['username' => 'squad_member', 'name' => 'Hafiz Rahman']);
        $player = Player::create(['user_id' => $linked->id, 'full_name' => 'Hafiz Rahman', 'preferred_position' => 'FWD']);
        $this->team->players()->attach($player->id, ['status' => 'approved', 'jersey_number' => 9]);

        $this->actingAs($this->visitor)->get(route('teams.show', $this->team))
            ->assertOk()
            ->assertSee('Green / White kit · Home ground: Padang Astaka Gombak')
            ->assertSee('Sunday-league side from Gombak.')
            ->assertSee('Chat on WhatsApp')
            ->assertSee('wa.me/601122334455', false)
            ->assertSee($linked->profileUrl(), false)
            ->assertSee($this->manager->profileUrl(), false)
            ->assertSee('Request to join')
            ->assertSee('Back to Teams')
            ->assertDontSee('Edit team');

        $this->actingAs($this->manager)->get(route('teams.show', $this->team))
            ->assertOk()
            ->assertSee('Edit team')
            ->assertSee('Manage squad')
            ->assertDontSee('Request to join');
    }

    public function test_hidden_team_whatsapp_is_not_sent_to_visitors(): void
    {
        $this->team->update(['whatsapp_visible' => false]);

        $this->actingAs($this->visitor)->get(route('teams.show', $this->team))
            ->assertOk()
            ->assertDontSee('wa.me/601122334455', false)
            ->assertDontSee('011-2233 4455');

        $this->actingAs($this->manager)->get(route('teams.show', $this->team))
            ->assertSee('011-2233 4455')
            ->assertSee('hidden');
    }

    public function test_join_request_states_and_members_are_not_downgraded(): void
    {
        $this->actingAs($this->visitor)->post(route('teams.join', $this->team))->assertSessionHas('error');

        $card = Player::create(['user_id' => $this->visitor->id, 'full_name' => 'Visitor']);
        $this->visitor->refresh();
        $this->actingAs($this->visitor)->post(route('teams.join', $this->team))->assertSessionHas('success');
        $this->actingAs($this->visitor)->get(route('teams.show', $this->team))->assertSee('Join request sent');

        $this->team->players()->updateExistingPivot($card->id, ['status' => 'approved']);
        $this->actingAs($this->visitor)->post(route('teams.join', $this->team))->assertSessionHas('error');
        $this->assertSame('approved', $this->team->players()->where('players.id', $card->id)->first()->pivot->status);
        $this->actingAs($this->visitor)->get(route('teams.show', $this->team))->assertSee('In this squad');
    }

    public function test_team_settings_save_cover_about_and_whatsapp_switch(): void
    {
        Storage::fake('public');

        $this->actingAs($this->manager)->put(route('teams.update', $this->team), $this->teamSettings([
            'about' => 'New about text.',
            'home_venue' => 'Padang Gombak 2',
            'cover_photo' => UploadedFile::fake()->image('cover.jpg', 1200, 300),
        ]))->assertSessionHas('success');

        $this->team->refresh();
        $this->assertSame('New about text.', $this->team->about);
        $this->assertSame('Padang Gombak 2', $this->team->home_venue);
        $this->assertFalse($this->team->whatsapp_visible);
        Storage::disk('public')->assertExists($this->team->cover_photo);

        $cover = $this->team->cover_photo;
        $this->actingAs($this->manager)->put(route('teams.update', $this->team), $this->teamSettings([
            'whatsapp_visible' => '1', 'remove_cover' => '1',
        ]))->assertSessionHas('success');

        $this->team->refresh();
        $this->assertTrue($this->team->whatsapp_visible);
        $this->assertNull($this->team->cover_photo);
        Storage::disk('public')->assertMissing($cover);

        $this->actingAs($this->visitor)->put(route('teams.update', $this->team), $this->teamSettings())->assertForbidden();
    }

    public function test_link_codes_on_the_squad_page_are_for_the_manager_only(): void
    {
        $card = Player::create(['full_name' => 'Unlinked Player']);
        $this->team->players()->attach($card->id, ['status' => 'approved']);

        $member = User::factory()->create(['username' => 'squad_mate']);
        $memberCard = Player::create(['user_id' => $member->id, 'full_name' => 'Squad Mate']);
        $this->team->players()->attach($memberCard->id, ['status' => 'approved']);

        $this->actingAs($this->manager)->get(route('teams.my'))->assertOk()->assertSee($card->link_code)->assertSee($member->profileUrl(), false);
        $this->actingAs($member)->get(route('teams.my'))->assertOk()->assertDontSee($card->link_code)->assertSee('Not on XI yet');
    }
}
