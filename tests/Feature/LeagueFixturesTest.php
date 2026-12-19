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

class LeagueFixturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['username' => 'league_admin']);
    }

    /** @return array<int, Team> */
    private function leagueWithTeams(string $format, int $teams, array $overrides = []): array
    {
        $league = League::create(array_merge([
            'admin_id' => $this->admin->id,
            'name' => 'Test ' . $format,
            'format' => $format,
            'max_teams' => max(2, $teams),
            'venue' => 'Padang Astaka',
            'district' => 'Gombak',
            'state' => 'Selangor',
            'is_public' => true,
        ], $overrides));

        $list = [];
        for ($i = 1; $i <= $teams; $i++) {
            $manager = User::factory()->create(['username' => 'mgr_' . $league->id . '_' . $i]);
            $team = Team::create(['manager_id' => $manager->id, 'name' => "{$league->name} Team {$i}", 'district' => 'Gombak', 'state' => 'Selangor']);
            $league->teams()->attach($team->id, ['status' => 'approved']);
            $list[] = $team;
        }

        return [$league, $list];
    }

    private function generate(League $league, array $extra = [])
    {
        return $this->actingAs($this->admin)->post(route('leagues.fixtures.generate', $league), array_merge([
            'first_match' => now()->addWeek()->format('Y-m-d\TH:i'),
            'interval_days' => 7,
        ], $extra));
    }

    private function saveResult(League $league, Fixture $fixture, int $home, int $away, array $extra = [])
    {
        // Results can only be entered after kick-off, so jump to just after the match.
        $this->travelTo($fixture->match_date->copy()->addHours(2));

        try {
            return $this->actingAs($this->admin)->put(route('leagues.fixtures.result.save', [$league, $fixture]), array_merge([
                'home_score' => $home,
                'away_score' => $away,
            ], $extra));
        } finally {
            $this->travelBack();
        }
    }

    private function row(League $league, Team $team): object
    {
        return app(StandingsService::class)->table($league)->firstWhere('team.id', $team->id);
    }

    public function test_round_robin_generation_with_bye_and_double_leg(): void
    {
        [$league] = $this->leagueWithTeams('round_robin', 5);

        $this->generate($league)->assertSessionHas('success');
        $league->refresh();

        $this->assertSame(10, $league->fixtures()->count());
        $this->assertSame(5, (int) $league->fixtures()->max('round'));
        $this->assertSame('ongoing', $league->status);
        $this->assertNotNull($league->fixtures_generated_at);

        // Locked: cannot generate twice, cannot remove teams.
        $this->generate($league)->assertSessionHas('error');
        $team = $league->approvedTeams()->first();
        $this->actingAs($this->admin)->delete(route('leagues.teams.remove', [$league, $team]))->assertSessionHas('error');

        $this->actingAs($this->admin)->get(route('leagues.fixtures.index', $league))->assertOk()->assertSee('BYE:');

        // Reset, then double round-robin.
        $this->actingAs($this->admin)->delete(route('leagues.fixtures.reset', $league))->assertSessionHas('success');
        $this->assertSame('open', $league->fresh()->status);
        $this->generate($league, ['legs' => 2]);
        $this->assertSame(20, $league->fixtures()->count());
        $this->assertSame(2, $league->fresh()->legs);
    }

    public function test_generation_needs_two_teams_and_a_future_date(): void
    {
        [$league] = $this->leagueWithTeams('round_robin', 1);
        $this->generate($league)->assertSessionHas('error');

        [$league2] = $this->leagueWithTeams('knockout', 2, ['name' => 'Other']);
        $this->generate($league2, ['first_match' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('first_match');
        $this->assertSame(0, Fixture::count());
    }

    public function test_results_update_standings_idempotently_and_team_records(): void
    {
        [$league, [$a, $b]] = $this->leagueWithTeams('round_robin', 2);
        $this->generate($league);
        $fixture = $league->fixtures()->sole();
        [$home, $away] = $fixture->home_team_id === $a->id ? [$a, $b] : [$b, $a];

        $this->saveResult($league, $fixture, 3, 1)->assertSessionHas('success');
        $this->assertSame([1, 1, 3, 1, 3], [$this->row($league, $home)->played, $this->row($league, $home)->won, $this->row($league, $home)->goals_for, $this->row($league, $home)->goals_against, $this->row($league, $home)->points]);
        $this->assertSame(0, $this->row($league, $away)->points);
        $this->assertSame('completed', $league->fresh()->status);
        $this->assertSame(1, $home->fresh()->wins);
        $this->assertSame(1, $away->fresh()->losses);

        // Edit to a draw: recalculated, no drift.
        $this->saveResult($league, $fixture, 2, 2);
        $this->assertSame([1, 0, 1, 1], [$this->row($league, $home)->played, $this->row($league, $home)->won, $this->row($league, $home)->drawn, $this->row($league, $home)->points]);
        $this->assertSame([0, 1, 0], [$home->fresh()->wins, $home->fresh()->draws, $home->fresh()->losses]);

        // Change points system: table recalculated.
        $league->update(['points_draw' => 2]);
        app(StandingsService::class)->recalculate($league);
        $this->assertSame(2, $this->row($league, $home)->points);

        // Clear result: back to zero and league back in progress.
        $this->actingAs($this->admin)->delete(route('leagues.fixtures.result.clear', [$league, $fixture]))->assertSessionHas('success');
        $this->assertSame(0, $this->row($league, $home)->played);
        $this->assertSame('ongoing', $league->fresh()->status);
        $this->assertSame(0, $home->fresh()->draws);
    }

    public function test_goalscorers_are_validated_and_listed_as_top_scorers(): void
    {
        [$league, [$a, $b]] = $this->leagueWithTeams('round_robin', 2);
        $striker = Player::create(['full_name' => 'Ahmad Alip']);
        $a->players()->attach($striker->id, ['status' => 'approved', 'jersey_number' => 11]);
        $outsider = Player::create(['full_name' => 'Not In Squad']);

        $this->generate($league);
        $fixture = $league->fixtures()->sole();
        $aSide = $fixture->home_team_id === $a->id ? 'home' : 'away';
        [$aScore, $bScore] = [2, 0];
        $scores = $aSide === 'home' ? [$aScore, $bScore] : [$bScore, $aScore];

        // More scorer goals than the score.
        $this->saveResult($league, $fixture, ...array_merge($scores, [[$aSide . '_goals' => [$striker->id => 3]]]))->assertSessionHas('error');
        // Player not in the squad.
        $this->saveResult($league, $fixture, ...array_merge($scores, [[$aSide . '_goals' => [$outsider->id => 1]]]))->assertSessionHas('error');
        $this->assertFalse($fixture->fresh()->isCompleted());

        $this->saveResult($league, $fixture, ...array_merge($scores, [[$aSide . '_goals' => [$striker->id => 1], $aSide . '_own_goals' => 1]]))->assertSessionHas('success');

        $this->assertSame(1, (int) $a->players()->where('players.id', $striker->id)->first()->pivot->goals);
        $this->actingAs($this->admin)->get(route('leagues.show', $league))
            ->assertOk()->assertSee('Top Goalscorers')->assertSee('Ahmad Alip');
        $this->actingAs($this->admin)->get(route('leagues.fixtures.result', [$league, $fixture]))
            ->assertOk()->assertSee('Ahmad Alip');
    }

    public function test_manual_fixture_scheduling_and_reschedule(): void
    {
        [$league, [$a, $b]] = $this->leagueWithTeams('round_robin', 2);

        $this->actingAs($this->admin)->post(route('leagues.fixtures.store', $league), [
            'home_team_id' => $a->id, 'away_team_id' => $a->id, 'round' => 1, 'match_date' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('away_team_id');

        $this->actingAs($this->admin)->post(route('leagues.fixtures.store', $league), [
            'home_team_id' => $a->id, 'away_team_id' => $b->id, 'round' => 1, 'match_date' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $fixture = $league->fixtures()->sole();
        $this->assertSame('Matchday 1', $fixture->round_label);
        $this->assertSame('Padang Astaka', $fixture->venue);
        $this->assertSame('ongoing', $league->fresh()->status);

        $newDate = now()->addDays(3)->setTime(21, 0);
        $this->actingAs($this->admin)->put(route('leagues.fixtures.update', [$league, $fixture]), [
            'match_date' => $newDate->format('Y-m-d\TH:i'), 'venue' => 'Padang B', 'round_label' => 'Opening Day',
        ])->assertSessionHas('success');
        $this->assertSame(['Padang B', 'Opening Day'], [$fixture->fresh()->venue, $fixture->fresh()->round_label]);

        $this->actingAs($this->admin)->delete(route('leagues.fixtures.destroy', [$league, $fixture]))->assertSessionHas('success');
        $this->assertSame('open', $league->fresh()->status);
    }

    public function test_fixture_from_another_league_is_not_reachable(): void
    {
        [$league] = $this->leagueWithTeams('round_robin', 2);
        [$other] = $this->leagueWithTeams('knockout', 2, ['name' => 'Other']);
        $this->generate($other);
        $foreign = $other->fixtures()->first();

        $this->actingAs($this->admin)->get(route('leagues.fixtures.result', [$league, $foreign]))->assertNotFound();
    }

    public function test_knockout_with_byes_advances_winners_to_the_final(): void
    {
        [$league] = $this->leagueWithTeams('knockout', 5);
        $this->generate($league)->assertSessionHas('success');

        // 5 teams -> bracket of 8: one quarter-final + one semi-final between two BYE teams.
        $this->assertSame(1, $league->fixtures()->where('round', 1)->count());
        $this->assertSame(1, $league->fixtures()->where('round', 2)->count());
        $this->assertSame('Quarter-Final', $league->fixtures()->where('round', 1)->value('round_label'));

        $this->actingAs($this->admin)->get(route('leagues.show', $league))->assertOk()->assertSee('Knockout Bracket')->assertSee('BYE');

        // Level quarter-final needs a chosen winner.
        $qf = $league->fixtures()->where('round', 1)->sole();
        $this->saveResult($league, $qf, 1, 1)->assertSessionHas('error');
        $this->saveResult($league, $qf, 1, 1, ['winner_team_id' => $qf->away_team_id])->assertSessionHas('success');

        // Second semi-final now exists: BYE team vs QF winner.
        $semis = $league->fixtures()->where('round', 2)->orderBy('bracket_slot')->get();
        $this->assertCount(2, $semis);
        $this->assertTrue($semis->contains(fn ($f) => $f->involves($qf->away_team_id)));

        foreach ($semis as $semi) {
            $this->saveResult($league, $semi, 2, 0)->assertSessionHas('success');
        }

        $final = $league->fixtures()->where('round', 3)->sole();
        $this->assertSame('Final', $final->round_label);
        $this->assertSame('ongoing', $league->fresh()->status);

        // Cannot change a semi-final winner once the final is played.
        $this->saveResult($league, $final, 0, 1)->assertSessionHas('success');
        $this->assertSame('completed', $league->fresh()->status);
        $this->saveResult($league, $semis[0], 0, 2)->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('leagues.fixtures.result.clear', [$league, $semis[0]]))->assertSessionHas('error');

        // Clear the final, then a semi-final result change moves the new winner into the final.
        $this->actingAs($this->admin)->delete(route('leagues.fixtures.result.clear', [$league, $final]));
        $this->saveResult($league, $semis[0], 0, 2)->assertSessionHas('success');
        $this->assertTrue($final->fresh()->involves($semis[0]->away_team_id));

        // Clearing a semi-final removes the unplayed final.
        $this->actingAs($this->admin)->delete(route('leagues.fixtures.result.clear', [$league, $semis[0]]))->assertSessionHas('success');
        $this->assertSame(0, $league->fixtures()->where('round', 3)->count());
    }

    public function test_knockout_with_eight_teams_creates_seven_matches_in_total(): void
    {
        [$league] = $this->leagueWithTeams('knockout', 8);
        $this->generate($league);

        while ($next = $league->fixtures()->where('status', 'scheduled')->orderBy('round')->first()) {
            $this->saveResult($league, $next, 1, 0);
        }

        $this->assertSame(7, $league->fixtures()->count());
        $this->assertSame('completed', $league->fresh()->status);
    }

    public function test_deleting_a_league_removes_its_fixtures_instead_of_turning_them_into_friendlies(): void
    {
        [$league, [$a]] = $this->leagueWithTeams('round_robin', 2);
        $this->generate($league);
        $this->saveResult($league, $league->fixtures()->first(), 1, 0);
        $this->assertSame(1, $a->fresh()->wins + $a->fresh()->losses);

        $this->actingAs($this->admin)->delete(route('leagues.destroy', $league))->assertRedirect(route('leagues.index'));

        $this->assertSame(0, Fixture::count());
        $this->assertSame(0, $a->fresh()->wins + $a->fresh()->losses);
    }

    public function test_finished_match_cannot_be_rescheduled_into_the_future(): void
    {
        [$league] = $this->leagueWithTeams('round_robin', 2);
        $this->generate($league);
        $fixture = $league->fixtures()->first();
        $this->saveResult($league, $fixture, 2, 1)->assertSessionHas('success');

        $this->travelTo($fixture->match_date->copy()->addDay());
        $playedOn = $fixture->match_date->copy();

        $this->actingAs($this->admin)->put(route('leagues.fixtures.update', [$league, $fixture]), [
            'match_date' => now()->addWeek()->format('Y-m-d\TH:i'), 'venue' => 'Padang B',
        ])->assertSessionHas('error');
        $this->assertSame($playedOn->format('Y-m-d H:i'), $fixture->fresh()->match_date->format('Y-m-d H:i'));
        $this->assertSame('completed', $fixture->fresh()->status);

        // Correcting the date to an earlier day, or only the venue, is still fine.
        $this->actingAs($this->admin)->put(route('leagues.fixtures.update', [$league, $fixture]), [
            'match_date' => $playedOn->copy()->subHours(3)->format('Y-m-d\TH:i'), 'venue' => 'Padang B',
        ])->assertSessionHas('success');
        $this->assertSame('Padang B', $fixture->fresh()->venue);

        $this->travelBack();
    }

    public function test_home_page_league_position_matches_the_league_table(): void
    {
        $league = League::create([
            'admin_id' => $this->admin->id, 'name' => 'Tie League', 'format' => 'round_robin', 'max_teams' => 4,
            'venue' => 'Padang Astaka', 'district' => 'Gombak', 'state' => 'Selangor', 'is_public' => true,
        ]);

        // Level on everything: the table breaks the tie by name, so Alpha is 1st even though Zulu joined first.
        $zuluManager = User::factory()->create(['username' => 'zulu_mgr']);
        $zulu = Team::create(['manager_id' => $zuluManager->id, 'name' => 'Zulu FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $alphaManager = User::factory()->create(['username' => 'alpha_mgr']);
        $alpha = Team::create(['manager_id' => $alphaManager->id, 'name' => 'Alpha FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $league->teams()->attach($zulu->id, ['status' => 'approved']);
        $league->teams()->attach($alpha->id, ['status' => 'approved']);

        $this->assertSame(2, $this->row($league, $zulu)->position);

        $this->actingAs($zuluManager)->get('/home')->assertOk()
            ->assertSeeInOrder(['Tie League', '2nd', '0 pts']);
        $this->actingAs($alphaManager)->get('/home')->assertOk()
            ->assertSeeInOrder(['Tie League', '1st', '0 pts']);
    }

    public function test_home_page_shows_cup_status_for_knockout_leagues(): void
    {
        [$league, $teams] = $this->leagueWithTeams('knockout', 4, ['name' => 'Gombak Cup']);
        $this->generate($league);

        $semi = $league->fixtures()->where('round', 1)->orderBy('bracket_slot')->first();
        $this->saveResult($league, $semi, 2, 0)->assertSessionHas('success');

        $winner = User::find(Team::find($semi->home_team_id)->manager_id);
        $loser = User::find(Team::find($semi->away_team_id)->manager_id);

        $this->actingAs($winner)->get('/home')->assertOk()->assertSeeInOrder(['Gombak Cup', 'Still in', 'Cup']);
        $this->actingAs($loser)->get('/home')->assertOk()->assertSeeInOrder(['Gombak Cup', 'Knocked out', 'Cup'])->assertDontSee('0 pts');
    }
}
