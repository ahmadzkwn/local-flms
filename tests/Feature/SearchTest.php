<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Top-bar search for teams and leagues.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $userCount = 0;

    private function makeUser(): User
    {
        return User::factory()->create(['username' => 'user_' . (++$this->userCount)]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['username' => 'searcher']);
    }

    private function team(string $name, string $district = 'Gombak'): Team
    {
        $manager = $this->makeUser();

        return Team::create(['manager_id' => $manager->id, 'name' => $name, 'district' => $district, 'state' => 'Selangor']);
    }

    private function league(string $name, bool $public = true, ?User $admin = null): League
    {
        return League::create([
            'admin_id' => ($admin ?? $this->makeUser())->id,
            'name' => $name,
            'format' => 'round_robin',
            'max_teams' => 8,
            'venue' => 'Padang Astaka',
            'district' => 'Kajang',
            'state' => 'Selangor',
            'is_public' => $public,
        ]);
    }

    public function test_top_bar_search_form_points_at_the_search_page(): void
    {
        $this->actingAs($this->user)->get('/home')
            ->assertOk()
            ->assertSee('action="' . route('search') . '"', false)
            ->assertSee('name="q"', false);
    }

    public function test_search_finds_teams_by_name_or_district_and_leagues_by_name(): void
    {
        $this->team('Gombak Rangers FC');
        $this->team('Kajang Warriors', 'Kajang');
        $this->team('Shah Alam Stars', 'Shah Alam');
        $this->league('Kajang Weekend League');

        $response = $this->actingAs($this->user)->get(route('search', ['q' => 'kajang']))->assertOk();

        $this->assertSame(['Kajang Warriors'], $response->viewData('teams')->pluck('name')->all());
        $this->assertSame(['Kajang Weekend League'], $response->viewData('leagues')->pluck('name')->all());
        $response->assertSee('Kajang Warriors')->assertSee('Kajang Weekend League')->assertDontSee('Shah Alam Stars');

        $this->actingAs($this->user)->get(route('search', ['q' => 'Rangers']))
            ->assertSee('Gombak Rangers FC')
            ->assertSee(route('teams.show', Team::firstWhere('name', 'Gombak Rangers FC')));
    }

    public function test_private_leagues_are_only_found_by_their_admin_and_member_teams(): void
    {
        $admin = $this->makeUser();
        $private = $this->league('Secret Invitational Cup', false, $admin);
        $this->league('Secret Public Shield');

        $this->actingAs($this->user)->get(route('search', ['q' => 'secret']))
            ->assertOk()
            ->assertSee('Secret Public Shield')
            ->assertDontSee('Secret Invitational Cup');

        $this->actingAs($admin)->get(route('search', ['q' => 'secret']))->assertSee('Secret Invitational Cup');

        $myTeam = Team::create(['manager_id' => $this->user->id, 'name' => 'Searcher FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $private->teams()->attach($myTeam->id, ['status' => 'approved']);

        $this->actingAs($this->user)->get(route('search', ['q' => 'secret']))->assertSee('Secret Invitational Cup');

        $private->teams()->updateExistingPivot($myTeam->id, ['status' => 'rejected']);
        $this->actingAs($this->user)->get(route('search', ['q' => 'secret']))->assertDontSee('Secret Invitational Cup');
    }

    public function test_short_or_empty_query_returns_nothing_and_needs_login(): void
    {
        $this->team('A Team');

        $response = $this->actingAs($this->user)->get(route('search', ['q' => 'a']))->assertOk();
        $this->assertCount(0, $response->viewData('teams'));
        $this->actingAs($this->user)->get(route('search'))->assertOk();

        auth()->logout();
        $this->get(route('search', ['q' => 'team']))->assertRedirect(route('login'));
    }
}
