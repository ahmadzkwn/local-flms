<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LeagueMembershipTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private League $league;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['username' => 'league_admin']);
        $this->league = League::create([
            'admin_id' => $this->admin->id,
            'name' => 'Gombak Futsal League',
            'format' => 'round_robin',
            'max_teams' => 2,
            'venue' => 'Padang Astaka Gombak',
            'district' => 'Gombak',
            'state' => 'Selangor',
            'is_public' => true,
        ]);
    }

    /** @return array{0: User, 1: Team} */
    private function manager(string $name): array
    {
        $user = User::factory()->create(['username' => strtolower(str_replace(' ', '_', $name))]);
        $team = Team::create(['manager_id' => $user->id, 'name' => $name, 'district' => 'Gombak', 'state' => 'Selangor']);

        return [$user, $team];
    }

    private function entryStatus(Team $team): ?string
    {
        return $this->league->teams()->where('teams.id', $team->id)->first()?->pivot->status;
    }

    public function test_create_league_generates_a_10_character_code_and_redirects_to_console(): void
    {
        $response = $this->actingAs($this->admin)->post(route('leagues.store'), [
            'name' => 'Ampang League',
            'format' => 'knockout',
            'max_teams' => 8,
            'venue' => 'Padang Ampang',
            'district' => 'Ampang',
            'state' => 'Selangor',
            'is_public' => '1',
        ]);

        $league = League::where('name', 'Ampang League')->sole();
        $response->assertRedirect(route('leagues.manage', $league));
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{10}$/', $league->join_code);
        $this->assertSame([3, 1, 0], [$league->points_win, $league->points_draw, $league->points_loss]);

        $this->actingAs($this->admin)->get(route('leagues.manage', $league))
            ->assertOk()
            ->assertSee($league->join_code)
            ->assertSee('Regenerate Code');
    }

    public function test_join_code_admits_until_full_then_queues_in_order(): void
    {
        [$u1, $t1] = $this->manager('Alpha FC');
        [$u2, $t2] = $this->manager('Bravo FC');
        [$u3, $t3] = $this->manager('Charlie FC');
        [$u4, $t4] = $this->manager('Delta FC');

        foreach ([$u1, $u2, $u3, $u4] as $user) {
            $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => strtolower($this->league->join_code)])
                ->assertRedirect(route('leagues.show', $this->league));
        }

        $this->assertSame('approved', $this->entryStatus($t1));
        $this->assertSame('approved', $this->entryStatus($t2));
        $this->assertSame('waitlisted', $this->entryStatus($t3));
        $this->assertSame('waitlisted', $this->entryStatus($t4));
        $this->assertSame([1, 2], $this->league->waitlistedTeams()->get()->pluck('pivot.queue_position')->map(fn ($p) => (int) $p)->all());

        // Same team again is blocked.
        $this->actingAs($u1)->post(route('leagues.join-code'), ['join_code' => $this->league->join_code])->assertSessionHas('error');
        $this->assertSame(4, $this->league->teams()->count());

        // Alpha withdraws -> Charlie (queue #1) promoted, Delta becomes #1.
        $this->actingAs($u1)->delete(route('leagues.withdraw', $this->league))->assertSessionHas('success');
        $this->assertNull($this->entryStatus($t1));
        $this->assertSame('approved', $this->entryStatus($t3));
        $this->assertSame(1, (int) $this->league->waitlistedTeams()->first()->pivot->queue_position);
    }

    public function test_invalid_or_regenerated_code_is_rejected(): void
    {
        [$user] = $this->manager('Alpha FC');
        $oldCode = $this->league->join_code;

        $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => 'WRONGCODE9'])->assertSessionHas('error');

        $this->actingAs($this->admin)->post(route('leagues.code.regenerate', $this->league))->assertSessionHas('success');
        $this->assertNotSame($oldCode, $this->league->fresh()->join_code);

        $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => $oldCode])->assertSessionHas('error');
        $this->assertSame(0, $this->league->teams()->count());
    }

    public function test_join_code_attempts_are_rate_limited(): void
    {
        [$user] = $this->manager('Alpha FC');
        RateLimiter::clear('league-code:' . $user->id);

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => 'BADCODE' . $i . 'XX']);
        }

        $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => $this->league->join_code])
            ->assertSessionHas('error', 'Too many join code attempts. Please wait a minute and try again.');
        $this->assertSame(0, $this->league->teams()->count());
    }

    public function test_user_without_team_cannot_join(): void
    {
        $user = User::factory()->create(['username' => 'no_team']);

        $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => $this->league->join_code])->assertSessionHas('error');
        $this->actingAs($user)->post(route('leagues.request', $this->league))->assertSessionHas('error');
        $this->assertSame(0, $this->league->teams()->count());
    }

    public function test_request_approve_reject_flow_respects_slots(): void
    {
        [$u1, $t1] = $this->manager('Alpha FC');
        [$u2, $t2] = $this->manager('Bravo FC');
        [$u3, $t3] = $this->manager('Charlie FC');

        foreach ([$u1, $u2, $u3] as $user) {
            $this->actingAs($user)->post(route('leagues.request', $this->league))->assertSessionHas('success');
        }
        $this->actingAs($u1)->post(route('leagues.request', $this->league))->assertSessionHas('error'); // duplicate

        $this->assertSame('pending', $this->entryStatus($t1));

        $this->actingAs($this->admin)->patch(route('leagues.teams.approve', [$this->league, $t1]))->assertSessionHas('success');
        $this->actingAs($this->admin)->patch(route('leagues.teams.approve', [$this->league, $t2]))->assertSessionHas('success');
        $this->actingAs($this->admin)->patch(route('leagues.teams.approve', [$this->league, $t3]))->assertSessionHas('error'); // full

        $this->actingAs($this->admin)->patch(route('leagues.teams.reject', [$this->league, $t3]))->assertSessionHas('success');
        $this->assertSame('rejected', $this->entryStatus($t3));

        // Declined team cannot spam requests, but a join code invitation still works.
        $this->actingAs($u3)->post(route('leagues.request', $this->league))->assertSessionHas('error');
        $this->actingAs($u3)->post(route('leagues.join-code'), ['join_code' => $this->league->join_code]);
        $this->assertSame('waitlisted', $this->entryStatus($t3));

        // Raising max slots pulls the queue in.
        $this->actingAs($this->admin)->put(route('leagues.update', $this->league), [
            'name' => $this->league->name, 'format' => 'round_robin', 'max_teams' => 3,
            'venue' => $this->league->venue, 'district' => 'Gombak', 'state' => 'Selangor', 'is_public' => '1',
        ])->assertSessionHas('success');
        $this->assertSame('approved', $this->entryStatus($t3));

        // Cannot drop max slots below approved count.
        $this->actingAs($this->admin)->put(route('leagues.update', $this->league), [
            'name' => $this->league->name, 'format' => 'round_robin', 'max_teams' => 2,
            'venue' => $this->league->venue, 'district' => 'Gombak', 'state' => 'Selangor',
        ])->assertSessionHasErrors('max_teams');
    }

    public function test_only_the_league_admin_can_use_admin_actions(): void
    {
        [$user, $team] = $this->manager('Alpha FC');
        $this->actingAs($user)->post(route('leagues.request', $this->league));

        $this->actingAs($user)->get(route('leagues.manage', $this->league))->assertForbidden();
        $this->actingAs($user)->get(route('leagues.fixtures.index', $this->league))->assertForbidden();
        $this->actingAs($user)->post(route('leagues.code.regenerate', $this->league))->assertForbidden();
        $this->actingAs($user)->patch(route('leagues.teams.approve', [$this->league, $team]))->assertForbidden();
        $this->actingAs($user)->delete(route('leagues.destroy', $this->league))->assertForbidden();
        $this->actingAs($user)->post(route('leagues.fixtures.generate', $this->league), [
            'first_match' => now()->addDay()->format('Y-m-d\TH:i'), 'interval_days' => 7,
        ])->assertForbidden();

        $this->assertSame('pending', $this->entryStatus($team));
    }

    public function test_private_league_is_hidden_from_browse_and_outsiders_but_joinable_by_code(): void
    {
        $this->league->update(['is_public' => false]);
        [$user, $team] = $this->manager('Alpha FC');

        $this->actingAs($user)->get(route('leagues.index'))->assertOk()->assertDontSee('Gombak Futsal League');
        $this->actingAs($user)->get(route('leagues.show', $this->league))->assertForbidden();
        $this->actingAs($user)->post(route('leagues.request', $this->league))->assertForbidden();

        $this->actingAs($user)->post(route('leagues.join-code'), ['join_code' => $this->league->join_code]);
        $this->assertSame('approved', $this->entryStatus($team));

        $this->actingAs($user)->get(route('leagues.show', $this->league))->assertOk();
        $this->actingAs($user)->get(route('leagues.index'))->assertSee('Gombak Futsal League')->assertSee('Joined');
    }

    public function test_browse_filters_by_search_format_and_open_slots(): void
    {
        [$viewer] = $this->manager('Viewer FC');
        $otherAdmin = User::factory()->create(['username' => 'other_admin']);
        $base = ['admin_id' => $otherAdmin->id, 'venue' => 'Pitch', 'state' => 'Selangor', 'is_public' => true];

        League::create($base + ['name' => 'Putrajaya League', 'format' => 'round_robin', 'max_teams' => 8, 'district' => 'Putrajaya']);
        League::create($base + ['name' => 'Cyberjaya Cup', 'format' => 'knockout', 'max_teams' => 8, 'district' => 'Cyberjaya']);
        $full = League::create($base + ['name' => 'Full House League', 'format' => 'round_robin', 'max_teams' => 2, 'district' => 'Ampang']);
        League::create(array_merge($base, ['name' => 'Hidden League', 'format' => 'round_robin', 'max_teams' => 8, 'district' => 'Ampang', 'is_public' => false]));

        foreach (['Filler A', 'Filler B'] as $name) {
            [, $t] = $this->manager($name);
            $full->teams()->attach($t->id, ['status' => 'approved']);
        }

        $this->actingAs($viewer)->get(route('leagues.index'))
            ->assertSee('Putrajaya League')->assertSee('Cyberjaya Cup')->assertSee('Full House League')->assertDontSee('Hidden League');

        $this->actingAs($viewer)->get(route('leagues.index', ['q' => 'cyberjaya']))
            ->assertSee('Cyberjaya Cup')->assertDontSee('Putrajaya League');

        $this->actingAs($viewer)->get(route('leagues.index', ['format' => 'knockout']))
            ->assertSee('Cyberjaya Cup')->assertDontSee('Putrajaya League');

        $this->actingAs($viewer)->get(route('leagues.index', ['open_slots' => 1]))
            ->assertSee('Putrajaya League')->assertDontSee('Full House League');
    }

    public function test_league_pages_render_for_admin_and_public(): void
    {
        [$user] = $this->manager('Alpha FC');

        $this->actingAs($this->admin)->get(route('leagues.index'))->assertOk()->assertSee('My Leagues')->assertSee('Admin');
        $this->actingAs($this->admin)->get(route('leagues.create'))->assertOk()->assertSee('Create League');
        $this->actingAs($this->admin)->get(route('leagues.fixtures.index', $this->league))->assertOk()->assertSee('at least 2 approved teams');
        $this->actingAs($user)->get(route('leagues.show', $this->league))->assertOk()->assertSee('Request to Join');
    }
}
