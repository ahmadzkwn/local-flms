<?php

namespace App\Http\Controllers;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use App\Models\FixtureGoal;
use App\Models\League;
use App\Models\Team;
use App\Services\LeagueMembership;
use App\Services\StandingsService;
use App\Services\TeamRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * League Admin console: settings, invite code, join requests, priority queue and teams.
 */
class MyLeagueController extends Controller
{
    public function manage(League $league): View
    {
        Gate::authorize('manage', $league);

        $withProfile = fn ($q) => $q->withCount(['players as squad_count' => fn ($p) => $p->where('player_team.status', 'approved')]);

        $pending = $league->pendingTeams()->tap($withProfile)->get();
        $waitlisted = $league->waitlistedTeams()->tap($withProfile)->get();
        $approved = $league->approvedTeams()->tap($withProfile)->orderBy('name')->get();
        $rejected = $league->teams()->wherePivot('status', 'rejected')->orderBy('name')->get();

        $league->loadCount([
            'fixtures',
            'fixtures as completed_fixtures_count' => fn ($q) => $q->where('status', 'completed'),
        ]);

        return view('leagues.manage', compact('league', 'pending', 'waitlisted', 'approved', 'rejected'));
    }

    public function update(Request $request, League $league, LeagueMembership $membership, StandingsService $standings): RedirectResponse
    {
        Gate::authorize('manage', $league);

        $approvedCount = $league->approvedTeams()->count();
        $rules = CreateLeagueController::rules();
        $rules['max_teams'][] = 'min:' . max(League::MIN_TEAMS, $approvedCount);

        $validated = $request->validate($rules, CreateLeagueController::messages() + [
            'max_teams.min' => 'Max team slots cannot go below the ' . $approvedCount . ' teams already approved.',
        ]);

        // Structural settings are locked once fixtures exist.
        if ($league->isLocked() && ($validated['format'] !== $league->format || (int) $validated['max_teams'] !== $league->max_teams)) {
            throw new LeagueActionException('Format and max team slots are locked because fixtures already exist. Reset the fixtures to change them.');
        }

        if ($request->hasFile('logo')) {
            if ($league->logo) {
                Storage::disk('public')->delete($league->logo);
            }
            $league->logo = $request->file('logo')->store('league-logos', 'public');
        }

        $pointsChanged = (int) ($validated['points_win'] ?? 3) !== $league->points_win
            || (int) ($validated['points_draw'] ?? 1) !== $league->points_draw
            || (int) ($validated['points_loss'] ?? 0) !== $league->points_loss;

        $league->update([
            'name' => $validated['name'],
            'logo' => $league->logo,
            'format' => $validated['format'],
            'max_teams' => $validated['max_teams'],
            'venue' => $validated['venue'],
            'district' => $validated['district'],
            'state' => $validated['state'],
            'registration_fee' => $validated['registration_fee'] ?? 0,
            'registration_rules' => $validated['registration_rules'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'is_public' => $request->boolean('is_public'),
            'points_win' => $validated['points_win'] ?? 3,
            'points_draw' => $validated['points_draw'] ?? 1,
            'points_loss' => $validated['points_loss'] ?? 0,
        ]);

        if ($pointsChanged) {
            $standings->recalculate($league);
        }

        // More slots? Pull teams in from the priority queue.
        $promoted = DB::transaction(fn () => $membership->promoteFromQueue($league->fresh()));

        $message = 'League settings saved.';
        if ($promoted) {
            $message .= ' ' . collect($promoted)->pluck('name')->join(', ') . ' moved in from the priority queue.';
        }

        return back()->with('success', $message);
    }

    /**
     * Invalidate the current join code immediately and issue a new one.
     */
    public function regenerateCode(League $league): RedirectResponse
    {
        Gate::authorize('manage', $league);

        $league->update(['join_code' => League::generateUniqueCode()]);

        return back()->with('success', 'New join code: ' . $league->join_code . '. The old code no longer works.');
    }

    public function approve(League $league, Team $team, LeagueMembership $membership): RedirectResponse
    {
        Gate::authorize('manage', $league);
        $membership->approve($league, $team);

        return back()->with('success', $team->name . ' approved into ' . $league->name . '.');
    }

    public function reject(League $league, Team $team, LeagueMembership $membership): RedirectResponse
    {
        Gate::authorize('manage', $league);
        $membership->reject($league, $team);

        return back()->with('success', $team->name . '\'s request was declined.');
    }

    public function removeTeam(League $league, Team $team, LeagueMembership $membership): RedirectResponse
    {
        Gate::authorize('manage', $league);
        $promoted = $membership->remove($league, $team);

        $message = $team->name . ' was removed from the league.';
        if ($promoted) {
            $message .= ' ' . collect($promoted)->pluck('name')->join(', ') . ' moved in from the priority queue.';
        }

        return back()->with('success', $message);
    }

    public function destroy(League $league, TeamRecordService $records): RedirectResponse
    {
        Gate::authorize('manage', $league);

        DB::transaction(function () use ($league, $records) {
            // fixtures.league_id is "set null on delete", which would turn league matches
            // into friendlies, so delete them explicitly first.
            $fixtures = $league->fixtures()->get(['id', 'home_team_id', 'away_team_id']);
            $playerPairs = FixtureGoal::whereIn('fixture_id', $fixtures->pluck('id'))->whereNotNull('player_id')
                ->get(['team_id', 'player_id'])->map(fn ($g) => [$g->team_id, $g->player_id])->unique()->values()->all();

            FixtureGoal::whereIn('fixture_id', $fixtures->pluck('id'))->delete();
            Fixture::whereIn('id', $fixtures->pluck('id'))->delete();

            if ($league->logo) {
                Storage::disk('public')->delete($league->logo);
            }

            $league->delete();

            $records->recalculate(...$fixtures->flatMap(fn ($f) => [$f->home_team_id, $f->away_team_id])->unique()->all());
            $records->recalculatePlayerGoals($playerPairs);
        });

        return redirect()->route('leagues.index')->with('success', 'League "' . $league->name . '" was deleted.');
    }
}
