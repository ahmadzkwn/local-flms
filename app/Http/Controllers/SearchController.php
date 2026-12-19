<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Top-bar search: finds teams and leagues by name, venue or area.
 * Leagues only show if the user may see them (public, run by them, or their team is in it).
 */
class SearchController extends Controller
{
    private const LIMIT = 24;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $teams = collect();
        $leagues = collect();

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';

            $teams = Team::query()
                ->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('district', 'like', $like)
                    ->orWhere('state', 'like', $like))
                ->orderBy('name')
                ->limit(self::LIMIT)
                ->get();

            $user = Auth::user();
            $myTeamIds = $user->managedTeams()->pluck('id')
                ->merge($user->player?->teams()->wherePivot('status', 'approved')->pluck('teams.id') ?? [])
                ->unique()->all();

            $leagues = League::query()
                ->where(fn ($visible) => $visible->where('is_public', true)
                    ->orWhere('admin_id', $user->id)
                    ->orWhereHas('teams', fn ($t) => $t->whereIn('teams.id', $myTeamIds)->where('league_team.status', '!=', 'rejected')))
                ->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('venue', 'like', $like)
                    ->orWhere('district', 'like', $like)
                    ->orWhere('state', 'like', $like))
                ->withCount(['teams as approved_teams_count' => fn ($t) => $t->where('league_team.status', 'approved')])
                ->orderBy('name')
                ->limit(self::LIMIT)
                ->get();
        }

        return view('search.index', compact('q', 'teams', 'leagues'));
    }
}
