<?php

namespace App\Http\Controllers;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use App\Models\League;
use App\Services\FixtureGenerator;
use App\Services\KnockoutProgression;
use App\Services\RefereeBooking;
use App\Services\ResultRecorder;
use App\Services\StandingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * League Admin fixture console: generate, schedule, reschedule and record results.
 */
class LeagueFixtureController extends Controller
{
    public function index(League $league, KnockoutProgression $progression): View
    {
        Gate::authorize('manage', $league);

        $fixtures = $league->fixtures()
            ->with(['homeTeam', 'awayTeam', 'winnerTeam', 'submittedByTeam', 'goals.player', 'referee.refereeProfile', 'pendingRefereeRequest.referee'])
            ->orderBy('round')->orderBy('match_date')->orderBy('id')
            ->get();

        $approvedTeams = $league->approvedTeams()->orderBy('name')->get();

        // Teams sitting out each round-robin matchday (BYE)
        $byes = $league->isRoundRobin()
            ? $fixtures->groupBy('round_label')->map(function ($roundFixtures) use ($approvedTeams) {
                $playing = $roundFixtures->flatMap(fn ($f) => [$f->home_team_id, $f->away_team_id]);
                return $approvedTeams->whereNotIn('id', $playing)->pluck('name');
            })
            : collect();

        return view('leagues.fixtures', [
            'league' => $league,
            'rounds' => $fixtures->groupBy(fn ($f) => $f->round_label ?: 'Other Fixtures'),
            'fixtureCount' => $fixtures->count(),
            'completedCount' => $fixtures->where('status', 'completed')->count(),
            'approvedTeams' => $approvedTeams,
            'byes' => $byes,
            'bracket' => $league->isKnockout() ? $progression->bracket($league) : [],
            'nextRound' => (int) $fixtures->max('round') + 1,
            // Step 3 of the three-way score check: both teams agreed, or one disputed
            'reports' => $fixtures->filter->awaitsAdmin()->sortBy('match_date')->values(),
        ]);
    }

    public function generate(Request $request, League $league, FixtureGenerator $generator): RedirectResponse
    {
        Gate::authorize('manage', $league);

        $validated = $request->validate([
            'first_match' => ['required', 'date', 'after:now'],
            'interval_days' => ['required', 'integer', 'min:1', 'max:30'],
            'legs' => ['nullable', 'integer', 'in:1,2'],
            'venue' => ['nullable', 'string', 'max:150'],
        ], [
            'first_match.after' => 'The first match must be in the future.',
        ]);

        $created = $generator->generate(
            $league,
            Carbon::parse($validated['first_match']),
            (int) $validated['interval_days'],
            (int) ($validated['legs'] ?? 1),
            $validated['venue'] ?? null,
        );

        return redirect()->route('leagues.fixtures.index', $league)
            ->with('success', $created . ' fixtures created. Registration is now closed and the team list is locked.');
    }

    public function reset(League $league, FixtureGenerator $generator): RedirectResponse
    {
        Gate::authorize('manage', $league);
        $generator->reset($league);

        return redirect()->route('leagues.fixtures.index', $league)
            ->with('success', 'All fixtures and results were deleted. Registration is open again.');
    }

    /**
     * Manual match scheduling (round-robin leagues).
     */
    public function store(Request $request, League $league, StandingsService $standings): RedirectResponse
    {
        Gate::authorize('manage', $league);

        if ($league->isKnockout()) {
            throw new LeagueActionException('Knockout fixtures are created by the bracket. Use "Generate Bracket" instead.');
        }

        $approvedIds = $league->approvedTeams()->pluck('teams.id')->all();

        $validated = $request->validate([
            'home_team_id' => ['required', 'integer', Rule::in($approvedIds)],
            'away_team_id' => ['required', 'integer', Rule::in($approvedIds), 'different:home_team_id'],
            'round' => ['required', 'integer', 'min:1', 'max:999'],
            'round_label' => ['nullable', 'string', 'max:50'],
            'match_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:150'],
        ], [
            'home_team_id.in' => 'Choose a team that is approved in this league.',
            'away_team_id.in' => 'Choose a team that is approved in this league.',
            'away_team_id.different' => 'A team cannot play against itself.',
        ]);

        $league->fixtures()->create([
            'round' => $validated['round'],
            'round_label' => ($validated['round_label'] ?? null) ?: 'Matchday ' . $validated['round'],
            'home_team_id' => $validated['home_team_id'],
            'away_team_id' => $validated['away_team_id'],
            'match_date' => $validated['match_date'],
            'venue' => ($validated['venue'] ?? null) ?: $league->venue,
            'status' => 'scheduled',
        ]);

        $standings->refreshStatus($league);

        return back()->with('success', 'Match added to the schedule.');
    }

    /**
     * Reschedule: date/time, venue and (round-robin) matchday label.
     */
    public function update(Request $request, League $league, Fixture $fixture, RefereeBooking $booking): RedirectResponse
    {
        Gate::authorize('manage', $league);

        $validated = $request->validate([
            'match_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:150'],
            'round_label' => ['nullable', 'string', 'max:50'],
        ]);

        $fixture->fill([
            'match_date' => $validated['match_date'],
            'venue' => $validated['venue'],
            'round_label' => $league->isRoundRobin() && ! empty($validated['round_label']) ? $validated['round_label'] : $fixture->round_label,
        ]);
        $movedTimeOrPlace = $fixture->isDirty(['match_date', 'venue']);
        $fixture->save();

        // The referee agreed to the old time and venue: release them so a new request is sent.
        $released = $movedTimeOrPlace
            ? $booking->releaseFixture($fixture, 'The match was moved to ' . $fixture->kickOffLabel() . ' at ' . $fixture->venue . '.')
            : 0;

        return back()->with('success', $fixture->homeTeam->name . ' vs ' . $fixture->awayTeam->name . ' rescheduled.'
            . ($released ? ' Its referee booking was released. Send a new request for the new time.' : ''));
    }

    public function destroy(League $league, Fixture $fixture, StandingsService $standings): RedirectResponse
    {
        Gate::authorize('manage', $league);

        if ($league->isKnockout()) {
            throw new LeagueActionException('Knockout matches cannot be deleted one by one. Reset the fixtures to redraw the bracket.');
        }

        if ($fixture->isCompleted()) {
            throw new LeagueActionException('This match already has a result. Clear the result first, then delete it.');
        }

        if ($fixture->hasScoreReport()) {
            throw new LeagueActionException('A team has logged a score for this match. Approve or reject it first, then delete the match.');
        }

        $fixture->delete();
        $standings->refreshStatus($league);

        return back()->with('success', 'Match removed from the schedule.');
    }

    public function editResult(League $league, Fixture $fixture): View|RedirectResponse
    {
        Gate::authorize('manage', $league);

        if (! $fixture->isCompleted() && ! $fixture->hasKickedOff()) {
            return redirect()->route('leagues.fixtures.index', $league)
                ->with('error', 'This match has not kicked off yet (' . $fixture->kickOffLabel() . '). You can enter the result after kick-off.');
        }

        $fixture->load(['homeTeam', 'awayTeam', 'goals', 'submittedByTeam']);

        $squad = fn ($team) => $team->players()->wherePivot('status', 'approved')->orderBy('full_name')->get();

        return view('leagues.result', [
            'league' => $league,
            'fixture' => $fixture,
            'homeSquad' => $squad($fixture->homeTeam),
            'awaySquad' => $squad($fixture->awayTeam),
            'goalsByPlayer' => $fixture->goals->whereNotNull('player_id')->pluck('goals', 'player_id'),
            'homeOwnGoals' => (int) $fixture->goals->where('team_id', $fixture->home_team_id)->where('is_own_goal', true)->sum('goals'),
            'awayOwnGoals' => (int) $fixture->goals->where('team_id', $fixture->away_team_id)->where('is_own_goal', true)->sum('goals'),
        ]);
    }

    public function saveResult(Request $request, League $league, Fixture $fixture, ResultRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manage', $league);

        $validated = $request->validate([
            'home_score' => ['required', 'integer', 'min:0', 'max:99'],
            'away_score' => ['required', 'integer', 'min:0', 'max:99'],
            'winner_team_id' => ['nullable', 'integer'],
            'home_goals' => ['nullable', 'array'],
            'home_goals.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'away_goals' => ['nullable', 'array'],
            'away_goals.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'home_own_goals' => ['nullable', 'integer', 'min:0', 'max:99'],
            'away_own_goals' => ['nullable', 'integer', 'min:0', 'max:99'],
        ]);

        $recorder->record(
            $fixture,
            (int) $validated['home_score'],
            (int) $validated['away_score'],
            isset($validated['winner_team_id']) ? (int) $validated['winner_team_id'] : null,
            $validated['home_goals'] ?? [],
            $validated['away_goals'] ?? [],
            (int) ($validated['home_own_goals'] ?? 0),
            (int) ($validated['away_own_goals'] ?? 0),
        );

        return redirect()->route('leagues.fixtures.index', $league)
            ->with('success', 'Result saved: ' . $fixture->homeTeam->name . ' ' . $validated['home_score'] . ' - ' . $validated['away_score'] . ' ' . $fixture->awayTeam->name . '. Standings updated.');
    }

    public function clearResult(Request $request, League $league, Fixture $fixture, ResultRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manage', $league);
        $recorder->clear($fixture);

        // "Delete result" on the league page goes back there
        return redirect()->route($request->input('return') === 'league' ? 'leagues.show' : 'leagues.fixtures.index', $league)
            ->with('success', 'Result deleted: ' . $fixture->homeTeam->name . ' vs ' . $fixture->awayTeam->name . ' is back to scheduled and the '
                . ($league->isKnockout() ? 'bracket' : 'table') . ' was recalculated.');
    }
}
