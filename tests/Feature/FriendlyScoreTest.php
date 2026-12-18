<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Friendly score logging pop-up (score + goalscorers), the kick-off rule,
 * the result pop-up, and the Teams page layout changes.
 */
class FriendlyScoreTest extends TestCase
{
    use RefreshDatabase;

    private User $homeManager;
    private User $awayManager;
    private Team $homeTeam;
    private Team $awayTeam;
    private Player $striker;
    private Player $awayStriker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->homeManager = User::factory()->create(['username' => 'home_mgr']);
        $this->awayManager = User::factory()->create(['username' => 'away_mgr']);

        $this->homeTeam = Team::create(['manager_id' => $this->homeManager->id, 'name' => 'Gombak United FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->awayTeam = Team::create(['manager_id' => $this->awayManager->id, 'name' => 'Petaling Jaya City FC', 'district' => 'Petaling Jaya', 'state' => 'Selangor', 'open_for_friendlies' => false]);

        $this->striker = Player::create(['full_name' => 'Ahmad Gombak']);
        $this->homeTeam->players()->attach($this->striker->id, ['status' => 'approved', 'jersey_number' => 9]);

        $this->awayStriker = Player::create(['full_name' => 'Hafiz Petaling']);
        $this->awayTeam->players()->attach($this->awayStriker->id, ['status' => 'approved', 'jersey_number' => 10]);
    }

    private function friendly(array $overrides = []): Fixture
    {
        return Fixture::create(array_merge([
            'league_id' => null,
            'home_team_id' => $this->homeTeam->id,
            'away_team_id' => $this->awayTeam->id,
            'match_date' => now()->subHours(2),
            'venue' => 'Stamford Bridge',
            'status' => 'scheduled',
        ], $overrides));
    }

    private function logScore(Fixture $fixture, array $data, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->homeManager)
            ->from(route('teams.index', ['tab' => 'friendlies']))
            ->post(route('fixtures.score.submit', $fixture), array_merge(['score_fixture_id' => $fixture->id], $data));
    }

    private function playerGoals(Team $team, Player $player): int
    {
        return (int) $team->players()->where('players.id', $player->id)->first()->pivot->goals;
    }

    public function test_score_cannot_be_logged_before_kick_off(): void
    {
        $fixture = $this->friendly(['match_date' => now()->addDay()]);

        $this->logScore($fixture, ['home_score' => 2, 'away_score' => 0])->assertSessionHas('error');

        $this->assertSame('scheduled', $fixture->fresh()->status);
        $this->assertNull($fixture->fresh()->home_score);

        // The page shows a disabled Log Score button and no pop-up for it.
        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()
            ->assertSee('Opens at kick-off')
            ->assertDontSee('id="score-modal-' . $fixture->id . '"', false);
    }

    public function test_log_score_pop_up_lists_both_squads_after_kick_off(): void
    {
        $fixture = $this->friendly();

        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()
            ->assertSee('id="score-modal-' . $fixture->id . '"', false)
            ->assertSee('data-open-modal="score-modal-' . $fixture->id . '"', false)
            ->assertSee('Ahmad Gombak')
            ->assertSee('Hafiz Petaling')
            ->assertSee('home_goals[' . $this->striker->id . ']', false)
            ->assertDontSee('placeholder="Gombak"', false); // old inline score inputs are gone
    }

    public function test_score_with_goalscorers_goes_to_verification_and_counts_only_after_confirmation(): void
    {
        $fixture = $this->friendly();

        $this->logScore($fixture, [
            'home_score' => 3,
            'away_score' => 1,
            'home_goals' => [$this->striker->id => 2],
            'away_goals' => [$this->awayStriker->id => 1],
        ])->assertRedirect(route('teams.index', ['tab' => 'friendlies']))->assertSessionHas('success');

        $fixture->refresh();
        $this->assertSame('pending_confirmation', $fixture->status);
        $this->assertSame($this->homeTeam->id, $fixture->submitted_by_team_id);
        $this->assertSame(3, (int) $fixture->goals()->sum('goals'));

        // Not counted yet: the opponent has not confirmed.
        $this->assertSame(0, $this->playerGoals($this->homeTeam, $this->striker));

        // The opponent sees the scorers in Score Verification.
        $this->actingAs($this->awayManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertSee('Ahmad Gombak (2)');

        $this->actingAs($this->awayManager)->patch(route('fixtures.score.confirm', $fixture))->assertSessionHas('success');

        $this->assertSame('completed', $fixture->fresh()->status);
        $this->assertSame(2, $this->playerGoals($this->homeTeam, $this->striker));
        $this->assertSame(1, $this->playerGoals($this->awayTeam, $this->awayStriker));
        $this->assertSame(1, $this->homeTeam->fresh()->wins);
        $this->assertSame(1, $this->awayTeam->fresh()->losses);
    }

    public function test_dispute_clears_the_goalscorers(): void
    {
        $fixture = $this->friendly();
        $this->logScore($fixture, ['home_score' => 1, 'away_score' => 0, 'home_goals' => [$this->striker->id => 1]]);

        $this->actingAs($this->awayManager)->patch(route('fixtures.score.dispute', $fixture))->assertSessionHas('success');

        $fixture->refresh();
        $this->assertSame('scheduled', $fixture->status);
        $this->assertSame(0, $fixture->goals()->count());
        $this->assertSame(0, $this->playerGoals($this->homeTeam, $this->striker));
    }

    public function test_invalid_goal_sheets_are_rejected_and_the_pop_up_reopens(): void
    {
        $fixture = $this->friendly();

        // More goals assigned than scored.
        $this->logScore($fixture, ['home_score' => 1, 'away_score' => 0, 'home_goals' => [$this->striker->id => 2]])
            ->assertSessionHas('error');

        // Scorer from the other team's squad credited to the home team.
        $this->logScore($fixture, ['home_score' => 1, 'away_score' => 0, 'home_goals' => [$this->awayStriker->id => 1]])
            ->assertSessionHas('error');

        // Missing score.
        $this->logScore($fixture, ['home_score' => '', 'away_score' => 0])->assertSessionHasErrors('home_score');

        $this->assertSame('scheduled', $fixture->fresh()->status);
        $this->assertSame(0, $fixture->goals()->count());

        // After a rejected submit the page reopens that match's pop-up.
        $this->actingAs($this->homeManager)
            ->withSession(['_old_input' => ['score_fixture_id' => $fixture->id, 'home_score' => '1']])
            ->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertSee("getElementById('score-modal-{$fixture->id}')", false);
    }

    public function test_score_cannot_be_logged_twice_or_on_a_league_match(): void
    {
        $fixture = $this->friendly();
        $this->logScore($fixture, ['home_score' => 1, 'away_score' => 0]);

        // Already waiting for confirmation: a second submit is refused.
        $this->logScore($fixture, ['home_score' => 5, 'away_score' => 0], $this->awayManager)->assertSessionHas('error');
        $this->assertSame(1, $fixture->fresh()->home_score);

        // League matches are recorded by the league admin, not through the friendly flow.
        $league = League::create([
            'admin_id' => User::factory()->create(['username' => 'admin_x'])->id,
            'name' => 'Selangor Sunday League', 'format' => 'round_robin', 'max_teams' => 4,
            'venue' => 'Padang', 'district' => 'Gombak', 'state' => 'Selangor',
        ]);
        $leagueMatch = $this->friendly(['league_id' => $league->id]);

        $this->logScore($leagueMatch, ['home_score' => 9, 'away_score' => 0])->assertForbidden();
        $this->assertSame('scheduled', $leagueMatch->fresh()->status);
    }

    public function test_results_open_a_pop_up_with_goalscorers(): void
    {
        $fixture = $this->friendly(['status' => 'completed', 'home_score' => 2, 'away_score' => 1]);
        $fixture->goals()->create(['team_id' => $this->homeTeam->id, 'player_id' => $this->striker->id, 'goals' => 2]);
        $fixture->goals()->create(['team_id' => $this->awayTeam->id, 'player_id' => null, 'is_own_goal' => true, 'goals' => 1]);

        $this->actingAs($this->awayManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()
            ->assertSee('data-open-modal="result-modal-' . $fixture->id . '"', false)
            ->assertSee('id="result-modal-' . $fixture->id . '"', false)
            ->assertSee('Ahmad Gombak')
            ->assertSee('×2')
            ->assertSee('Own goal (by opponent)')
            ->assertSee('Gombak United FC won');
    }

    public function test_league_result_cannot_be_entered_before_kick_off(): void
    {
        $admin = User::factory()->create(['username' => 'league_boss']);
        $league = League::create([
            'admin_id' => $admin->id, 'name' => 'Gombak Cup', 'format' => 'round_robin', 'max_teams' => 4,
            'venue' => 'Padang', 'district' => 'Gombak', 'state' => 'Selangor', 'status' => 'ongoing',
        ]);
        $league->teams()->attach([$this->homeTeam->id => ['status' => 'approved'], $this->awayTeam->id => ['status' => 'approved']]);
        $fixture = $this->friendly(['league_id' => $league->id, 'match_date' => now()->addDays(2), 'round' => 1, 'round_label' => 'Matchday 1']);

        $this->actingAs($admin)->get(route('leagues.fixtures.result', [$league, $fixture]))
            ->assertRedirect(route('leagues.fixtures.index', $league))
            ->assertSessionHas('error');

        $this->actingAs($admin)->put(route('leagues.fixtures.result.save', [$league, $fixture]), ['home_score' => 1, 'away_score' => 0])
            ->assertSessionHas('error');
        $this->assertSame('scheduled', $fixture->fresh()->status);

        $this->actingAs($admin)->get(route('leagues.fixtures.index', $league))
            ->assertOk()->assertSee('Result after kick-off');
    }

    public function test_teams_tab_uses_browse_teams_layout_and_filters(): void
    {
        $this->actingAs($this->homeManager)->get(route('teams.index'))
            ->assertOk()
            ->assertSee('Browse Teams')
            ->assertSee('class="search-line"', false)
            ->assertSee('Open for friendlies only')
            ->assertSee('Petaling Jaya City FC');

        // Petaling Jaya is closed for friendlies, so the filter hides it.
        $this->actingAs($this->homeManager)->get(route('teams.index', ['friendlies_only' => 1]))
            ->assertOk()
            ->assertDontSee('Petaling Jaya City FC')
            ->assertSee('No teams match your search.');
    }

    public function test_create_team_and_create_league_buttons_match(): void
    {
        $newcomer = User::factory()->create(['username' => 'newcomer']);

        $teams = $this->actingAs($newcomer)->get(route('teams.index'))->assertOk()->getContent();
        $leagues = $this->actingAs($newcomer)->get(route('leagues.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/class="btn-create-pill">\s*<span class="material-icons">add_circle<\/span>\s*Create Team/', $teams);
        $this->assertMatchesRegularExpression('/class="lg-pill create">\s*<span class="material-icons">add_circle<\/span>\s*Create League/', $leagues);
    }
}
