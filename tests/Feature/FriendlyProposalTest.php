<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FriendlyProposalTest extends TestCase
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

    private function propose(array $overrides = [])
    {
        return $this->actingAs($this->homeManager)
            ->from(route('teams.show', $this->awayTeam))
            ->post(route('friendlies.propose'), array_merge([
                'opponent_team_id' => $this->awayTeam->id,
                'match_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'venue' => 'Padang Astaka Gombak',
            ], $overrides));
    }

    public function test_skill_tier_column_is_removed(): void
    {
        $this->assertFalse(Schema::hasColumn('teams', 'skill_tier'));
    }

    public function test_proposing_creates_a_requested_fixture_not_a_scheduled_one(): void
    {
        $this->propose()->assertRedirect(route('teams.show', $this->awayTeam))->assertSessionHas('success');

        $fixture = Fixture::sole();
        $this->assertSame('requested', $fixture->status);
        $this->assertSame($this->homeTeam->id, $fixture->home_team_id);
        $this->assertSame($this->awayTeam->id, $fixture->away_team_id);
        $this->assertSame('Padang Astaka Gombak', $fixture->venue);
    }

    public function test_cannot_propose_in_the_past_or_against_own_team(): void
    {
        $this->propose(['match_date' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('match_date');
        $this->propose(['opponent_team_id' => $this->homeTeam->id])->assertSessionHasErrors('opponent_team_id');

        $this->assertSame(0, Fixture::count());
    }

    public function test_duplicate_pending_proposal_is_blocked_in_both_directions(): void
    {
        $this->propose();
        $this->propose()->assertSessionHas('error');

        $this->actingAs($this->awayManager)
            ->post(route('friendlies.propose'), [
                'opponent_team_id' => $this->homeTeam->id,
                'match_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, Fixture::count());
    }

    public function test_receiver_sees_and_accepts_proposal_which_moves_to_upcoming_fixtures(): void
    {
        $this->propose();
        $fixture = Fixture::sole();

        $this->actingAs($this->awayManager)
            ->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertOk()
            ->assertSee('2. Fixture Proposals')
            ->assertSee('Gombak United FC')
            ->assertSee('Accept')
            ->assertSee('Find Team To Play With')
            ->assertDontSee('Add Agreed Fixture');

        $this->actingAs($this->awayManager)
            ->patch(route('friendlies.accept', $fixture))
            ->assertSessionHas('success');

        $this->assertSame('scheduled', $fixture->fresh()->status);
    }

    public function test_receiver_can_decline_and_proposer_can_cancel(): void
    {
        $this->propose();
        $fixture = Fixture::sole();

        $this->actingAs($this->awayManager)->patch(route('friendlies.decline', $fixture))->assertSessionHas('success');
        $this->assertSame('declined', $fixture->fresh()->status);

        // After a decline, a new proposal is allowed again.
        $this->propose()->assertSessionHas('success');
        $second = Fixture::where('status', 'requested')->sole();

        $this->actingAs($this->homeManager)->delete(route('friendlies.cancel', $second))->assertSessionHas('success');
        $this->assertNull($second->fresh());
    }

    public function test_proposer_cannot_accept_own_proposal_and_receiver_cannot_cancel_it(): void
    {
        $this->propose();
        $fixture = Fixture::sole();

        $this->actingAs($this->homeManager)->patch(route('friendlies.accept', $fixture))->assertForbidden();
        $this->actingAs($this->awayManager)->delete(route('friendlies.cancel', $fixture))->assertForbidden();

        $this->assertSame('requested', $fixture->fresh()->status);
    }

    public function test_other_team_page_shows_proposal_states(): void
    {
        $this->actingAs($this->homeManager)
            ->get(route('teams.show', $this->awayTeam))
            ->assertOk()
            ->assertSee('Propose a Friendly')
            ->assertSee('Send Fixture Proposal');

        $this->propose();

        $this->actingAs($this->homeManager)
            ->get(route('teams.show', $this->awayTeam))
            ->assertSee('Fixture Proposal Sent')
            ->assertSee('Cancel Proposal');

        $this->actingAs($this->awayManager)
            ->get(route('teams.show', $this->homeTeam))
            ->assertSee('Gombak United FC Wants to Play You')
            ->assertSee('Decline');
    }

    public function test_teams_tab_has_no_skill_tier_filter_and_has_browse_teams_anchor(): void
    {
        $this->actingAs($this->homeManager)
            ->get(route('teams.index'))
            ->assertOk()
            ->assertSee('Browse Teams')
            ->assertSee('id="browse-teams"', false)
            ->assertDontSee('Skill Tier');

        // "Find Team To Play With" points at the Browse Teams section.
        $this->actingAs($this->homeManager)
            ->get(route('teams.index', ['tab' => 'friendlies']))
            ->assertSee('#browse-teams', false);
    }

    public function test_team_can_be_created_without_skill_tier(): void
    {
        $user = User::factory()->create(['username' => 'new_mgr']);

        $this->actingAs($user)
            ->post(route('teams.store'), [
                'name' => 'Shah Alam Rangers',
                'district' => 'Shah Alam',
                'state' => 'Selangor',
                'whatsapp_number' => '60123456789',
            ])
            ->assertRedirect(route('teams.index'));

        $this->assertDatabaseHas('teams', ['name' => 'Shah Alam Rangers']);
    }
}
