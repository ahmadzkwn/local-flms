<?php

namespace App\Http\Controllers;

use App\Models\FixtureGoal;
use App\Models\League;
use App\Models\Team;
use App\Services\KnockoutProgression;
use App\Services\LeagueMembership;
use App\Services\StandingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Leagues page (My Leagues + Browse Leagues), public league detail and both ways of joining.
 */
class LeagueController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $managedTeam = $user->managedTeams()->first();
        $teamIds = $this->userTeamIds();

        // ---- My Leagues ------------------------------------------------------
        $administered = League::where('admin_id', $user->id)
            ->withCount([
                'teams as approved_teams_count' => fn ($q) => $q->where('league_team.status', 'approved'),
                'teams as pending_requests_count' => fn ($q) => $q->where('league_team.status', 'pending'),
            ])
            ->latest()
            ->get();

        $participating = $teamIds->isEmpty()
            ? collect()
            : League::where('admin_id', '!=', $user->id)
                ->whereHas('teams', fn ($q) => $q->whereIn('teams.id', $teamIds)->whereIn('league_team.status', ['approved', 'pending', 'waitlisted']))
                ->with(['teams' => fn ($q) => $q->whereIn('teams.id', $teamIds)])
                ->withCount(['teams as approved_teams_count' => fn ($q) => $q->where('league_team.status', 'approved')])
                ->latest()
                ->get();

        $joined = $participating->filter(fn (League $l) => $l->teams->contains(fn ($t) => $t->pivot->status === 'approved'))->values();
        $waiting = $participating->reject(fn (League $l) => $l->teams->contains(fn ($t) => $t->pivot->status === 'approved'))->values();

        // ---- Browse Leagues (promoted only) -----------------------------------
        $excludeIds = $administered->pluck('id')->merge($participating->pluck('id'));

        $browse = League::where('is_public', true)
            ->whereNotIn('id', $excludeIds)
            ->withCount(['teams as approved_teams_count' => fn ($q) => $q->where('league_team.status', 'approved')])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . $request->string('q')->trim() . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('venue', 'like', $term)
                    ->orWhere('district', 'like', $term)
                    ->orWhere('state', 'like', $term));
            })
            ->when(in_array($request->query('format'), [League::FORMAT_ROUND_ROBIN, League::FORMAT_KNOCKOUT], true),
                fn ($q) => $q->where('format', $request->query('format')))
            ->when($request->boolean('open_slots'), function ($q) {
                $q->where('status', League::STATUS_OPEN)->whereRaw(
                    '(select count(*) from league_team where league_team.league_id = leagues.id and league_team.status = ?) < leagues.max_teams',
                    ['approved']
                );
            })
            ->orderByRaw("case status when 'open' then 0 when 'ongoing' then 1 else 2 end")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $declinedIds = $managedTeam
            ? $managedTeam->leagues()->wherePivot('status', 'rejected')->pluck('leagues.id')->all()
            : [];

        return view('leagues.index', compact('administered', 'joined', 'waiting', 'browse', 'managedTeam', 'declinedIds'));
    }

    public function show(League $league, StandingsService $standings, KnockoutProgression $progression): View
    {
        Gate::authorize('view', $league);

        $user = Auth::user();
        $league->load('admin')->loadCount(['teams as approved_teams_count' => fn ($q) => $q->where('league_team.status', 'approved')]);

        $fixtures = $league->fixtures()
            ->with(['homeTeam', 'awayTeam', 'winnerTeam', 'submittedByTeam', 'goals.player'])
            ->orderBy('round')->orderBy('match_date')->orderBy('id')
            ->get();

        $table = $league->isRoundRobin() ? $standings->table($league) : collect();
        $bracket = $league->isKnockout() ? $progression->bracket($league) : [];
        $approvedTeams = $league->approvedTeams()->orderBy('name')->get();
        $topScorers = $this->topScorers($league);

        $managedTeam = $user->managedTeams()->first();
        $myEntry = $managedTeam ? $league->teams()->where('teams.id', $managedTeam->id)->first()?->pivot : null;
        $isAdmin = $league->isAdministeredBy($user);

        // My team's matches that need a score, or whose score is being checked
        $myChecks = $managedTeam
            ? $fixtures->filter(fn ($f) => $f->involves($managedTeam->id)
                && (($f->status === 'scheduled' && $f->hasKickedOff()) || $f->hasScoreReport()))->values()
            : collect();

        return view('leagues.show', [
            'league' => $league,
            'isAdmin' => $isAdmin,
            'reports' => $isAdmin ? $fixtures->filter->awaitsAdmin()->sortBy('match_date')->values() : collect(),
            'myChecks' => $myChecks,
            'rounds' => $fixtures->groupBy(fn ($f) => $f->round_label ?: 'Fixtures'),
            'table' => $table,
            'bracket' => $bracket,
            'approvedTeams' => $approvedTeams,
            'topScorers' => $topScorers,
            'managedTeam' => $managedTeam,
            'myEntry' => $myEntry,
        ]);
    }

    /**
     * Private 10-character code: instant entry if a slot is free, else priority queue.
     * Rate limited (see AppServiceProvider "league-code").
     */
    public function joinByCode(Request $request, LeagueMembership $membership): RedirectResponse
    {
        $request->validate(['join_code' => ['required', 'string', 'max:20']], [
            'join_code.required' => 'Enter the 10-character join code you got from the league admin.',
        ]);

        [$league, $status] = $membership->joinWithCode(Auth::user(), $request->input('join_code'));

        $message = $status === 'approved'
            ? 'You\'re in! Your team has joined ' . $league->name . '.'
            : $league->name . ' is full, so your team was added to the priority queue at position #'
                . $league->teams()->where('teams.id', $membership->managedTeam(Auth::user())->id)->first()->pivot->queue_position
                . '. You\'ll move in automatically if a slot opens.';

        return redirect()->route('leagues.show', $league)->with('success', $message);
    }

    public function requestToJoin(League $league, LeagueMembership $membership): RedirectResponse
    {
        Gate::authorize('view', $league);

        $membership->requestToJoin(Auth::user(), $league);

        return back()->with('success', 'Request sent! The admin of ' . $league->name . ' will review your team.');
    }

    public function withdraw(League $league, LeagueMembership $membership): RedirectResponse
    {
        $promoted = $membership->withdraw(Auth::user(), $league);

        $message = 'Your team has left ' . $league->name . '.';
        if ($promoted) {
            $message .= ' ' . collect($promoted)->pluck('name')->join(', ') . ' moved in from the priority queue.';
        }

        return redirect()->route('leagues.index')->with('success', $message);
    }

    /**
     * Teams the user manages or plays for (approved), for "My Leagues".
     */
    private function userTeamIds(): Collection
    {
        $user = Auth::user();
        $ids = $user->managedTeams()->pluck('id');

        if ($user->player) {
            $ids = $ids->merge($user->player->teams()->wherePivot('status', 'approved')->pluck('teams.id'));
        }

        return $ids->unique()->values();
    }

    private function topScorers(League $league): Collection
    {
        return FixtureGoal::query()
            ->select('fixture_goals.player_id', 'fixture_goals.team_id')
            ->selectRaw('sum(fixture_goals.goals) as total_goals')
            ->join('fixtures', 'fixtures.id', '=', 'fixture_goals.fixture_id')
            ->where('fixtures.league_id', $league->id)
            ->where('fixtures.status', 'completed') // goals in unapproved score reports do not count
            ->whereNotNull('fixture_goals.player_id')
            ->where('fixture_goals.is_own_goal', false)
            ->groupBy('fixture_goals.player_id', 'fixture_goals.team_id')
            ->orderByDesc('total_goals')
            ->limit(10)
            ->with(['player', 'team'])
            ->get();
    }
}
