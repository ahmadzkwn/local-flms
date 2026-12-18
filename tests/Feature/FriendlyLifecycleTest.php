<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Accepted friendlies can be rescheduled or called off, closed teams get no proposals,
 * stale proposals expire, profile history opens the result pop-up, Browse Teams pages.
 */
class FriendlyLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $homeManager;
    private User $awayManager;
    private Team $homeTeam;
    private Team $awayTeam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->homeManager = User::factory()->create(['username' => 'home_mgr']);
        $this->awayManager = User::factory()->create(['username' => 'away_mgr']);

        $this->homeTeam = Team::create([
            'manager_id' => $this->homeManager->id,
            'name' => 'Gombak United FC',
            'district' => 'Gombak',
            'state' => 'Selangor',
        ]);

        $this->awayTeam = Team::create([
            'manager_id' => $this->awayManager->id,
            'name' => 'Petaling Jaya City FC',
            'district' => 'Petaling Jaya',
            'state' => 'Selangor',
        ]);
    }

    private function friendly(array $overrides = []): Fixture
    {
        return Fixture::create(array_merge([
            'league_id' => null,
            'home_team_id' => $this->homeTeam->id,
            'away_team_id' => $this->awayTeam->id,
            'match_date' => now()->addDays(2),
            'venue' => 'Padang Astaka Gombak',
            'status' => 'scheduled',
        ], $overrides));
    }

    private function reschedule(User $manager, Fixture $fixture, array $overrides = [])
    {
        return $this->actingAs($manager)->patch(route('friendlies.reschedule', $fixture), array_merge([
            'match_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'venue' => '',
        ], $overrides));
    }

    // ---------- B1: reschedule / cancel an accepted friendly ----------

    public function test_away_manager_reschedules_and_home_manager_must_accept_the_new_date(): void
    {
        $fixture = $this->friendly();
        $newDate = now()->addDays(5)->setTime(20, 30);

        $this->reschedule($this->awayManager, $fixture, ['match_date' => $newDate->format('Y-m-d\TH:i'), 'venue' => 'Padang B'])
            ->assertRedirect(route('teams.index', ['tab' => 'friendlies']))
            ->assertSessionHas('success');

        $fixture->refresh();
        $this->assertSame('requested', $fixture->status);
        $this->assertSame('Padang B', $fixture->venue);
        $this->assertSame($newDate->format('Y-m-d H:i'), $fixture->match_date->format('Y-m-d H:i'));
        $this->assertSame($this->awayTeam->id, $fixture->proposerTeamId());

        // The proposal now waits on the home team, not on the team that sent it.
        $this->assertTrue(Fixture::awaitingAnswerFrom($this->homeTeam->id)->whereKey($fixture->id)->exists());
        $this->assertTrue(Fixture::proposedBy($this->awayTeam->id)->whereKey($fixture->id)->exists());
        $this->assertFalse(Fixture::awaitingAnswerFrom($this->awayTeam->id)->whereKey($fixture->id)->exists());

        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()
            ->assertSeeInOrder(['Incoming (Awaiting Your Response)', 'Petaling Jaya City FC', 'Outgoing (Awaiting Opponent Response)']);

        $this->actingAs($this->awayManager)->patch(route('friendlies.accept', $fixture))->assertForbidden();
        $this->actingAs($this->homeManager)->delete(route('friendlies.cancel', $fixture))->assertForbidden();

        $this->actingAs($this->homeManager)->patch(route('friendlies.accept', $fixture))->assertSessionHas('success');
        $this->assertSame('scheduled', $fixture->fresh()->status);
        $this->assertNull($fixture->fresh()->submitted_by_team_id);
    }

    public function test_reschedule_keeps_the_venue_when_left_blank_and_needs_a_future_date(): void
    {
        $fixture = $this->friendly();

        $this->reschedule($this->homeManager, $fixture, ['match_date' => now()->subDay()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('match_date');
        $this->assertSame('scheduled', $fixture->fresh()->status);

        $this->reschedule($this->homeManager, $fixture)->assertSessionHas('success');
        $this->assertSame('Padang Astaka Gombak', $fixture->fresh()->venue);
    }

    public function test_only_upcoming_friendlies_of_your_own_team_can_be_rescheduled_or_cancelled(): void
    {
        $outsider = User::factory()->create(['username' => 'outsider']);
        Team::create(['manager_id' => $outsider->id, 'name' => 'Outsider FC', 'district' => 'Klang', 'state' => 'Selangor']);

        $fixture = $this->friendly();
        $this->reschedule($outsider, $fixture)->assertForbidden();
        $this->actingAs($outsider)->delete(route('friendlies.cancel-match', $fixture))->assertForbidden();

        $waiting = $this->friendly(['status' => 'pending_confirmation', 'home_score' => 2, 'away_score' => 1, 'match_date' => now()->subHour()]);
        $this->reschedule($this->homeManager, $waiting)->assertSessionHas('error');
        $this->actingAs($this->homeManager)->delete(route('friendlies.cancel-match', $waiting))->assertSessionHas('error');
        $this->assertSame('pending_confirmation', $waiting->fresh()->status);
    }

    public function test_reschedule_is_blocked_while_another_proposal_between_the_teams_is_pending(): void
    {
        $fixture = $this->friendly();
        $this->friendly(['status' => 'requested', 'match_date' => now()->addDays(9), 'submitted_by_team_id' => $this->homeTeam->id]);

        $this->reschedule($this->awayManager, $fixture)->assertSessionHas('error');
        $this->assertSame('scheduled', $fixture->fresh()->status);
    }

    public function test_either_manager_can_cancel_an_accepted_friendly(): void
    {
        $first = $this->friendly();
        $this->actingAs($this->awayManager)->delete(route('friendlies.cancel-match', $first))
            ->assertRedirect(route('teams.index', ['tab' => 'friendlies']))
            ->assertSessionHas('success');
        $this->assertModelMissing($first);

        $second = $this->friendly();
        $this->actingAs($this->homeManager)->delete(route('friendlies.cancel-match', $second))->assertSessionHas('success');
        $this->assertModelMissing($second);
    }

    public function test_upcoming_friendly_shows_reschedule_and_cancel_options(): void
    {
        $this->friendly();

        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()
            ->assertSee('Reschedule / Cancel')
            ->assertSee('Send New Date')
            ->assertSee('Cancel Match');
    }

    // ---------- B2: closed teams get no proposals ----------

    public function test_team_closed_for_friendlies_cannot_receive_proposals(): void
    {
        $this->awayTeam->update(['open_for_friendlies' => false]);

        $this->actingAs($this->homeManager)->get(route('teams.show', $this->awayTeam))
            ->assertOk()
            ->assertSee('Not Taking Friendlies')
            ->assertDontSee(route('friendlies.propose'));

        $this->actingAs($this->homeManager)->post(route('friendlies.propose'), [
            'opponent_team_id' => $this->awayTeam->id,
            'match_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'venue' => 'Padang Astaka Gombak',
        ])->assertSessionHas('error');

        $this->assertSame(0, Fixture::count());
    }

    // ---------- B4: expired proposals are declined ----------

    public function test_proposals_whose_date_has_passed_are_declined_automatically(): void
    {
        $expired = $this->friendly(['status' => 'requested', 'match_date' => now()->subHour(), 'submitted_by_team_id' => $this->homeTeam->id]);
        $fresh = $this->friendly(['status' => 'requested', 'match_date' => now()->addDay(), 'submitted_by_team_id' => $this->homeTeam->id]);
        $scheduledInPast = $this->friendly(['match_date' => now()->subHour()]);

        $this->actingAs($this->awayManager)->get(route('teams.index', ['tab' => 'friendlies']))->assertOk();

        $this->assertSame('declined', $expired->fresh()->status);
        $this->assertSame('requested', $fresh->fresh()->status);
        $this->assertSame('scheduled', $scheduledInPast->fresh()->status);
    }

    public function test_expired_proposal_cannot_be_accepted_and_scheduler_task_is_registered(): void
    {
        $fixture = $this->friendly(['status' => 'requested', 'match_date' => now()->addHour(), 'submitted_by_team_id' => $this->homeTeam->id]);

        $this->travel(2)->hours();
        $this->actingAs($this->awayManager)->patch(route('friendlies.accept', $fixture))->assertSessionHas('error');
        $this->assertSame('declined', $fixture->fresh()->status);

        $this->artisan('schedule:list')->expectsOutputToContain('decline-expired-friendly-proposals')->assertSuccessful();
    }

    // ---------- D5: result pop-up from the profile's match history ----------

    public function test_team_profile_history_rows_open_the_result_pop_up(): void
    {
        $fixture = $this->friendly(['status' => 'completed', 'home_score' => 3, 'away_score' => 1, 'match_date' => now()->subDays(2)]);

        $this->actingAs($this->homeManager)->get(route('teams.show', $this->awayTeam))
            ->assertOk()
            ->assertSee('data-open-modal="result-modal-' . $fixture->id . '"', false)
            ->assertSee('id="result-modal-' . $fixture->id . '"', false)
            ->assertSee('Friendly');
    }

    // ---------- D6: Browse Teams pages at 12 ----------

    public function test_browse_teams_shows_twelve_teams_per_page(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $manager = User::factory()->create(['username' => 'extra_' . $i]);
            Team::create(['manager_id' => $manager->id, 'name' => sprintf('Browse Team %02d', $i), 'district' => 'Klang', 'state' => 'Selangor']);
        }

        // 13 extra teams + the away team = 14 others for the home manager.
        $first = $this->actingAs($this->homeManager)->get(route('teams.index'))->assertOk();
        $this->assertCount(12, $first->viewData('otherTeams')->items());
        $first->assertSee('Page 1 of 2')->assertSee('Next');

        $second = $this->actingAs($this->homeManager)->get(route('teams.index', ['page' => 2]))->assertOk();
        $this->assertCount(2, $second->viewData('otherTeams')->items());
        $second->assertSee('Page 2 of 2');

        // Paging keeps the search filters and jumps back to the Browse Teams section.
        $this->actingAs($this->homeManager)->get(route('teams.index', ['team_search' => 'Browse']))
            ->assertSee('team_search=Browse', false)
            ->assertSee('#browse-teams', false);
    }
}
