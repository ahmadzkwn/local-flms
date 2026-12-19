<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use App\Services\StandingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(StandingsService $standingsService): View
    {
        $user = Auth::user();

        // 1. Find user's primary team (either managed by user or joined via linked Player profile)
        $myTeam = $user->managedTeams()->first();

        if (!$myTeam && $user->player) {
            $myTeam = $user->player->teams()
                ->wherePivot('status', 'approved')
                ->first();
        }

        $nextMatch = null;
        $pendingRequestsCount = 0;
        $activeLeagues = collect();

        if ($myTeam) {
            // Next scheduled match (friendly or league)
            $nextMatch = Fixture::with(['homeTeam', 'awayTeam'])
                ->where('status', 'scheduled')
                ->where('match_date', '>=', now())
                ->where(function ($query) use ($myTeam) {
                    $query->where('home_team_id', $myTeam->id)
                          ->orWhere('away_team_id', $myTeam->id);
                })
                ->orderBy('match_date')
                ->first();

            // Count pending player join requests for this team
            $pendingRequestsCount = $myTeam->players()
                ->wherePivot('status', 'pending')
                ->count();

            // 2. Active leagues the team is approved in + live table rank
            $activeLeagues = $myTeam->leagues()
                ->wherePivot('status', 'approved')
                ->whereIn('leagues.status', ['open', 'ongoing'])
                ->get()
                ->map(function ($league) use ($myTeam, $standingsService) {
                    if ($league->isKnockout()) {
                        // Cups have no table: show whether the team is still in it.
                        $knockedOut = $league->fixtures()
                            ->where('status', 'completed')
                            ->where(fn ($q) => $q->where('home_team_id', $myTeam->id)->orWhere('away_team_id', $myTeam->id))
                            ->get()
                            ->contains(fn (Fixture $fixture) => $fixture->winnerId() !== null && $fixture->winnerId() !== $myTeam->id);
                        $league->rank_label = $knockedOut ? 'Knocked out' : 'Still in';
                        $league->points_label = 'Cup';
                    } else {
                        // Same order as the league table: points, goal difference, goals for, name.
                        $row = $standingsService->table($league)->firstWhere('team.id', $myTeam->id);
                        $league->rank_label = $row ? $this->ordinal($row->position) : '-';
                        $league->points_label = ($row->points ?? 0) . ' pts';
                    }

                    // Next fixture inside this specific league
                    $upcoming = Fixture::with(['homeTeam', 'awayTeam'])
                        ->where('league_id', $league->id)
                        ->where('status', 'scheduled')
                        ->where('match_date', '>=', now())
                        ->where(function ($q) use ($myTeam) {
                            $q->where('home_team_id', $myTeam->id)
                              ->orWhere('away_team_id', $myTeam->id);
                        })
                        ->orderBy('match_date')
                        ->first();

                    if ($upcoming) {
                        $opponent = $upcoming->home_team_id === $myTeam->id
                            ? $upcoming->awayTeam->name
                            : $upcoming->homeTeam->name;
                        $league->next_fixture_text = 'vs ' . $opponent . ' (' . $upcoming->match_date->format('D, g:i A') . ')';
                    } else {
                        $league->next_fixture_text = 'No fixture scheduled yet';
                    }

                    return $league;
                });
        }

        // 3. Nearby Discovery (filtered by user's saved district, falling back to state)
        $locationLabel = $user->district ?: ($user->state ?: 'All Areas');

        $friendlyTeamsQuery = Team::where('open_for_friendlies', true);
        if ($myTeam) {
            $friendlyTeamsQuery->where('id', '!=', $myTeam->id);
        }
        if ($user->district) {
            $friendlyTeamsQuery->where('district', $user->district);
        } elseif ($user->state) {
            $friendlyTeamsQuery->where('state', $user->state);
        }
        $friendlyTeams = $friendlyTeamsQuery->latest()->take(6)->get();

        $openLeaguesQuery = League::where('is_public', true)
            ->where('status', 'open')
            ->withCount(['teams as approved_teams_count' => function ($query) {
                $query->where('league_team.status', 'approved');
            }]);

        if ($user->district) {
            $openLeaguesQuery->where('district', $user->district);
        } elseif ($user->state) {
            $openLeaguesQuery->where('state', $user->state);
        }
        $openLeagues = $openLeaguesQuery->latest()->take(6)->get();

        return view('layouts.home', compact(
            'myTeam',
            'nextMatch',
            'pendingRequestsCount',
            'activeLeagues',
            'friendlyTeams',
            'openLeagues',
            'locationLabel'
        ));
    }

    private function ordinal(int $number): string
    {
        $suffixes = ['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'];
        if (($number % 100) >= 11 && ($number % 100) <= 13) {
            return $number . 'th';
        }
        return $number . $suffixes[$number % 10];
    }
}