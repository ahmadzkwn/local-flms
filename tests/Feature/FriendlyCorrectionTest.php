<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamRecordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Editing or deleting a verified friendly result needs both managers:
 * one asks, the other accepts (or declines); the one who asked can cancel.
 */
class FriendlyCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private User $homeManager;
    private User $awayManager;
    private Team $home;
    private Team $away;
    private Player $striker;
    private Player $winger;
    private Fixture $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->homeManager = User::factory()->create(['username' => 'fc_home']);
        $this->awayManager = User::factory()->create(['username' => 'fc_away']);
        $this->home = Team::create(['manager_id' => $this->homeManager->id, 'name' => 'Gombak United FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->away = Team::create(['manager_id' => $this->awayManager->id, 'name' => 'Petaling Jaya City FC', 'district' => 'Petaling Jaya', 'state' => 'Selangor']);

        $this->striker = Player::create(['full_name' => 'Ahmad Gombak']);
        $this->winger = Player::create(['full_name' => 'Faiz Gombak']);
        $this->home->players()->attach($this->striker->id, ['status' => 'approved']);
        $this->home->players()->attach($this->winger->id, ['status' => 'approved']);

        $this->fixture = Fixture::create([
            'league_id' => null, 'home_team_id' => $this->home->id, 'away_team_id' => $this->away->id,
            'match_date' => now()->subDays(2), 'venue' => 'Padang Astaka', 'status' => 'completed',
            'home_score' => 2, 'away_score' => 1, 'submitted_by_team_id' => $this->home->id,
        ]);
        $this->fixture->goals()->create(['team_id' => $this->home->id, 'player_id' => $this->striker->id, 'goals' => 2, 'is_own_goal' => false]);

        app(TeamRecordService::class)->recalculate($this->home->id, $this->away->id);
        app(TeamRecordService::class)->recalculatePlayerGoals([[$this->home->id, $this->striker->id]]);
    }

    private function goalsOf(Player $player): int
    {
        return (int) $this->home->players()->where('players.id', $player->id)->first()->pivot->goals;
    }

    private function requestEdit(?User $as = null, array $data = [])
    {
        return $this->actingAs($as ?? $this->homeManager)->post(route('friendlies.correction.request', $this->fixture), array_merge([
            'type' => 'edit', 'home_score' => 1, 'away_score' => 1, 'home_goals' => [$this->winger->id => 1],
        ], $data));
    }

    public function test_edit_applies_only_after_the_other_manager_accepts(): void
    {
        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()->assertSee('Request a change')->assertSee('Request delete');

        $this->requestEdit()->assertSessionHas('success');

        // Nothing changes yet
        $this->fixture->refresh();
        $this->assertSame(2, $this->fixture->home_score);
        $this->assertSame($this->home->id, $this->fixture->correction_by_team_id);
        $this->assertSame(1, $this->home->fresh()->wins);

        $this->actingAs($this->awayManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertSee('Change requests on verified results')->assertSee('Change to 1 - 1')->assertSee('Faiz Gombak');
        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))->assertSee('Cancel request');

        // The manager who asked cannot accept their own request
        $this->actingAs($this->homeManager)->patch(route('friendlies.correction.accept', $this->fixture))->assertForbidden();

        $this->actingAs($this->awayManager)->patch(route('friendlies.correction.accept', $this->fixture))->assertSessionHas('success');

        $this->fixture->refresh();
        $this->assertSame(1, $this->fixture->home_score);
        $this->assertSame(1, $this->fixture->away_score);
        $this->assertNull($this->fixture->correction);
        $this->assertSame(0, $this->home->fresh()->wins);
        $this->assertSame(1, $this->home->fresh()->draws);
        $this->assertSame(1, $this->away->fresh()->draws);
        $this->assertSame(0, $this->goalsOf($this->striker));
        $this->assertSame(1, $this->goalsOf($this->winger));
    }

    public function test_delete_needs_both_managers_and_updates_records(): void
    {
        $this->actingAs($this->awayManager)->post(route('friendlies.correction.request', $this->fixture), ['type' => 'delete', 'reason' => 'Never played.'])
            ->assertSessionHas('success');
        $this->assertNotNull($this->fixture->fresh());

        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertSee('Delete this result')->assertSee('Never played.');

        $this->actingAs($this->homeManager)->patch(route('friendlies.correction.accept', $this->fixture))->assertSessionHas('success');

        $this->assertNull(Fixture::find($this->fixture->id));
        $this->assertSame(0, $this->home->fresh()->wins);
        $this->assertSame(0, $this->away->fresh()->losses);
        $this->assertSame(0, $this->goalsOf($this->striker));
    }

    public function test_decline_and_cancel_keep_the_result(): void
    {
        $this->requestEdit();
        $this->actingAs($this->awayManager)->patch(route('friendlies.correction.decline', $this->fixture))->assertSessionHas('success');
        $this->assertNull($this->fixture->fresh()->correction);
        $this->assertSame(2, $this->fixture->fresh()->home_score);

        $this->requestEdit();
        $this->actingAs($this->awayManager)->delete(route('friendlies.correction.cancel', $this->fixture))->assertForbidden();
        $this->actingAs($this->homeManager)->delete(route('friendlies.correction.cancel', $this->fixture))->assertSessionHas('success');
        $this->assertNull($this->fixture->fresh()->correction);
    }

    public function test_request_rules(): void
    {
        // Outsiders cannot ask
        $outsider = User::factory()->create(['username' => 'fc_outsider']);
        Team::create(['manager_id' => $outsider->id, 'name' => 'Outsiders FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->requestEdit($outsider)->assertForbidden();

        // Same as the current result, or impossible scorers: refused
        $this->requestEdit(null, ['home_score' => 2, 'away_score' => 1, 'home_goals' => [$this->striker->id => 2]])->assertSessionHas('error');
        $this->requestEdit(null, ['home_goals' => [$this->winger->id => 3]])->assertSessionHas('error');
        $this->assertNull($this->fixture->fresh()->correction);

        // One request at a time
        $this->requestEdit()->assertSessionHas('success');
        $this->actingAs($this->awayManager)->post(route('friendlies.correction.request', $this->fixture), ['type' => 'delete'])->assertSessionHas('error');
        $this->assertSame('edit', $this->fixture->fresh()->correction['type']);

        // Only verified friendlies
        $pending = Fixture::create([
            'league_id' => null, 'home_team_id' => $this->home->id, 'away_team_id' => $this->away->id,
            'match_date' => now()->subDay(), 'venue' => 'Padang', 'status' => 'pending_confirmation', 'home_score' => 1, 'away_score' => 0,
            'submitted_by_team_id' => $this->home->id,
        ]);
        $this->actingAs($this->homeManager)->post(route('friendlies.correction.request', $pending), ['type' => 'delete'])->assertForbidden();
    }
}
