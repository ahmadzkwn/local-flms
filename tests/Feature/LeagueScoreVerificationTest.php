<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use App\Services\StandingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * League results are checked three ways: a team logs the score, the other team
 * confirms or disputes it, and the league admin approves it. Standings only move
 * after approval. The admin can also edit or delete any result directly.
 */
class LeagueScoreVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $homeManager;
    private User $awayManager;
    private League $league;
    private Team $home;
    private Team $away;
    private Player $striker;
    private Fixture $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['username' => 'lg_admin']);
        $this->homeManager = User::factory()->create(['username' => 'lg_home']);
        $this->awayManager = User::factory()->create(['username' => 'lg_away']);

        $this->league = League::create([
            'admin_id' => $this->admin->id, 'name' => 'Selangor Charity League', 'format' => 'round_robin', 'max_teams' => 4,
            'venue' => 'Padang Astaka', 'district' => 'Gombak', 'state' => 'Selangor', 'is_public' => true, 'status' => 'ongoing',
        ]);
        $this->home = Team::create(['manager_id' => $this->homeManager->id, 'name' => 'Gombak United FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->away = Team::create(['manager_id' => $this->awayManager->id, 'name' => 'Kajang Rovers', 'district' => 'Kajang', 'state' => 'Selangor']);
        $this->league->teams()->attach($this->home->id, ['status' => 'approved']);
        $this->league->teams()->attach($this->away->id, ['status' => 'approved']);

        $this->striker = Player::create(['full_name' => 'Ahmad Gombak']);
        $this->home->players()->attach($this->striker->id, ['status' => 'approved', 'jersey_number' => 9]);

        $this->fixture = $this->league->fixtures()->create([
            'round' => 1, 'round_label' => 'Matchday 1', 'home_team_id' => $this->home->id, 'away_team_id' => $this->away->id,
            'match_date' => now()->subHours(3), 'venue' => 'Padang Astaka', 'status' => 'scheduled',
        ]);
    }

    private function report(?User $as = null, array $data = [])
    {
        return $this->actingAs($as ?? $this->homeManager)->post(route('leagues.report.store', [$this->league, $this->fixture]), array_merge([
            'home_score' => 2, 'away_score' => 1, 'home_goals' => [$this->striker->id => 2],
        ], $data));
    }

    private function points(Team $team): int
    {
        $row = app(StandingsService::class)->table($this->league)->firstWhere('team.id', $team->id);

        return (int) ($row->points ?? 0);
    }

    private function strikerGoals(): int
    {
        return (int) $this->home->players()->where('players.id', $this->striker->id)->first()->pivot->goals;
    }

    public function test_full_three_way_flow_updates_standings_only_after_approval(): void
    {
        $this->actingAs($this->homeManager)->get(route('leagues.show', $this->league))->assertSee('Log score');
        $this->actingAs($this->homeManager)->get(route('leagues.report.create', [$this->league, $this->fixture]))
            ->assertOk()->assertSee('Send Score to Kajang Rovers');

        // 1. Home team logs the score
        $this->report()->assertRedirect(route('leagues.show', $this->league))->assertSessionHas('success');
        $this->fixture->refresh();
        $this->assertSame('pending_confirmation', $this->fixture->status);
        $this->assertSame($this->home->id, $this->fixture->submitted_by_team_id);
        $this->assertSame(0, $this->points($this->home));
        $this->assertSame(0, $this->strikerGoals());

        $this->actingAs($this->homeManager)->get(route('leagues.show', $this->league))->assertSee('Waiting for Kajang Rovers');
        $this->actingAs($this->awayManager)->get(route('leagues.show', $this->league))->assertSee('Confirm score')->assertSee('Dispute');
        $this->actingAs($this->awayManager)->get(route('home'))->assertSee('league scores waiting for you');

        // The team that logged it cannot confirm its own score
        $this->actingAs($this->homeManager)->patch(route('leagues.report.confirm', [$this->league, $this->fixture]))->assertForbidden();

        // 2. Away team confirms
        $this->actingAs($this->awayManager)->patch(route('leagues.report.confirm', [$this->league, $this->fixture]))->assertSessionHas('success');
        $this->assertSame('pending_approval', $this->fixture->fresh()->status);
        $this->assertSame(0, $this->points($this->home));

        $this->actingAs($this->admin)->get(route('leagues.fixtures.index', $this->league))
            ->assertSee('Score reports waiting for you')->assertSee('Approve');
        $this->actingAs($this->admin)->get(route('leagues.show', $this->league))->assertSee('1 result waiting for approval');

        // Only the league admin approves
        $this->actingAs($this->awayManager)->patch(route('leagues.report.approve', [$this->league, $this->fixture]))->assertForbidden();

        // 3. Admin approves: now it counts
        $this->actingAs($this->admin)->patch(route('leagues.report.approve', [$this->league, $this->fixture]))->assertSessionHas('success');
        $this->fixture->refresh();
        $this->assertSame('completed', $this->fixture->status);
        $this->assertSame(3, $this->points($this->home));
        $this->assertSame(0, $this->points($this->away));
        $this->assertSame(2, $this->strikerGoals());
        $this->assertSame(1, $this->home->fresh()->wins);
    }

    public function test_dispute_goes_to_the_admin_without_losing_the_report(): void
    {
        $this->report();

        $this->actingAs($this->awayManager)->patch(route('leagues.report.dispute', [$this->league, $this->fixture]), ['dispute_reason' => ''])
            ->assertSessionHasErrors('dispute_reason');

        $this->actingAs($this->awayManager)->patch(route('leagues.report.dispute', [$this->league, $this->fixture]), ['dispute_reason' => 'It finished 2-2.'])
            ->assertSessionHas('success');

        $this->fixture->refresh();
        $this->assertSame('disputed', $this->fixture->status);
        $this->assertSame(2, $this->fixture->home_score);
        $this->assertSame('It finished 2-2.', $this->fixture->dispute_reason);

        $this->actingAs($this->admin)->get(route('leagues.fixtures.index', $this->league))->assertSee('Disputed')->assertSee('It finished 2-2.');
        $this->actingAs($this->admin)->get(route('leagues.fixtures.result', [$this->league, $this->fixture]))
            ->assertOk()->assertSee('Gombak United FC reported 2 - 1.');

        // The admin corrects it directly: it counts straight away
        $this->actingAs($this->admin)->put(route('leagues.fixtures.result.save', [$this->league, $this->fixture]), [
            'home_score' => 2, 'away_score' => 2, 'home_goals' => [$this->striker->id => 1],
        ])->assertSessionHas('success');

        $this->fixture->refresh();
        $this->assertSame('completed', $this->fixture->status);
        $this->assertNull($this->fixture->dispute_reason);
        $this->assertSame(1, $this->points($this->home));
        $this->assertSame(1, $this->points($this->away));
        $this->assertSame(1, $this->strikerGoals());
    }

    public function test_admin_can_reject_a_report(): void
    {
        $this->report();
        $this->actingAs($this->awayManager)->patch(route('leagues.report.dispute', [$this->league, $this->fixture]), ['dispute_reason' => 'Wrong score.']);

        $this->actingAs($this->admin)->patch(route('leagues.report.reject', [$this->league, $this->fixture]))->assertSessionHas('success');

        $this->fixture->refresh();
        $this->assertSame('scheduled', $this->fixture->status);
        $this->assertNull($this->fixture->home_score);
        $this->assertNull($this->fixture->submitted_by_team_id);
        $this->assertSame(0, $this->fixture->goals()->count());

        // Either team can log it again
        $this->report($this->awayManager, ['home_score' => 1, 'away_score' => 1, 'home_goals' => []])->assertSessionHas('success');
        $this->assertSame($this->away->id, $this->fixture->fresh()->submitted_by_team_id);
    }

    public function test_only_the_two_teams_can_log_and_only_after_kick_off(): void
    {
        $outsider = User::factory()->create(['username' => 'lg_outsider']);
        Team::create(['manager_id' => $outsider->id, 'name' => 'Outsiders FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->report($outsider)->assertForbidden();
        $this->report($this->admin)->assertForbidden();

        $this->fixture->update(['match_date' => now()->addDay()]);
        $this->report()->assertSessionHas('error');
        $this->assertSame('scheduled', $this->fixture->fresh()->status);

        $this->fixture->update(['match_date' => now()->subHour()]);
        $this->report(null, ['home_goals' => [$this->striker->id => 5]])->assertSessionHas('error');
        $this->report()->assertSessionHas('success');

        // A second report is refused while one is being checked
        $this->report($this->awayManager)->assertSessionHas('error');
    }

    public function test_reported_goals_do_not_count_as_top_scorers_before_approval(): void
    {
        $this->report();

        $this->actingAs($this->admin)->get(route('leagues.show', $this->league))
            ->assertOk()
            ->assertSee('No goals recorded yet.');

        $this->actingAs($this->awayManager)->patch(route('leagues.report.confirm', [$this->league, $this->fixture]));
        $this->actingAs($this->admin)->patch(route('leagues.report.approve', [$this->league, $this->fixture]));
        $this->actingAs($this->admin)->get(route('leagues.show', $this->league))->assertDontSee('No goals recorded yet.');

    }

    public function test_a_match_with_a_score_report_cannot_be_deleted(): void
    {
        $this->report();

        $this->actingAs($this->admin)->delete(route('leagues.fixtures.destroy', [$this->league, $this->fixture]))->assertSessionHas('error');
        $this->assertNotNull($this->fixture->fresh());
    }

    public function test_admin_can_edit_and_delete_results_from_the_league_page(): void
    {
        $this->report();
        $this->actingAs($this->awayManager)->patch(route('leagues.report.confirm', [$this->league, $this->fixture]));
        $this->actingAs($this->admin)->patch(route('leagues.report.approve', [$this->league, $this->fixture]));

        $this->actingAs($this->admin)->get(route('leagues.show', $this->league))
            ->assertSee('Edit result of Gombak United FC vs Kajang Rovers')
            ->assertSee('Delete result of Gombak United FC vs Kajang Rovers');
        $this->actingAs($this->homeManager)->get(route('leagues.show', $this->league))
            ->assertDontSee('Delete result of');

        $this->actingAs($this->admin)->delete(route('leagues.fixtures.result.clear', [$this->league, $this->fixture]), ['return' => 'league'])
            ->assertRedirect(route('leagues.show', $this->league));

        $this->assertSame('scheduled', $this->fixture->fresh()->status);
        $this->assertSame(0, $this->points($this->home));
        $this->assertSame(0, $this->strikerGoals());
        $this->assertSame(0, $this->home->fresh()->wins);
    }

    public function test_knockout_level_score_needs_the_team_that_went_through(): void
    {
        $this->league->update(['format' => 'knockout']);
        $this->league->teams()->updateExistingPivot($this->home->id, ['draw_slot' => 0]);
        $this->league->teams()->updateExistingPivot($this->away->id, ['draw_slot' => 1]);
        $this->fixture->update(['round' => 1, 'bracket_slot' => 0, 'round_label' => 'Final']);

        $this->report(null, ['home_score' => 1, 'away_score' => 1, 'home_goals' => []])->assertSessionHas('error');
        $this->assertSame('scheduled', $this->fixture->fresh()->status);

        $this->report(null, ['home_score' => 1, 'away_score' => 1, 'home_goals' => [], 'winner_team_id' => $this->away->id])->assertSessionHas('success');
        $this->actingAs($this->awayManager)->patch(route('leagues.report.confirm', [$this->league, $this->fixture]));
        $this->actingAs($this->admin)->patch(route('leagues.report.approve', [$this->league, $this->fixture]))->assertSessionHas('success');

        $this->fixture->refresh();
        $this->assertSame('completed', $this->fixture->status);
        $this->assertSame($this->away->id, $this->fixture->winnerId());
    }
}
