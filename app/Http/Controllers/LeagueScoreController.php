<?php

namespace App\Http\Controllers;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use App\Services\GoalSheet;
use App\Services\ResultRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Three-way check for league results:
 *   1. Either team's manager logs the score after kick-off (pending_confirmation).
 *   2. The other manager confirms it (pending_approval) or disputes it (disputed).
 *   3. The league admin approves it, and only then do the standings change.
 * The league admin can still enter or correct any result directly (LeagueFixtureController).
 */
class LeagueScoreController extends Controller
{
    /** Score form for a team manager. */
    public function create(League $league, Fixture $fixture): View|RedirectResponse
    {
        $team = $this->myTeamIn($fixture);

        if ($fixture->status !== Fixture::STATUS_SCHEDULED) {
            return redirect()->route('leagues.show', $league)->with('error', 'A score for this match has already been logged.');
        }

        if (! $fixture->hasKickedOff()) {
            return redirect()->route('leagues.show', $league)
                ->with('error', 'You can log the score after kick-off (' . $fixture->kickOffLabel() . ').');
        }

        $fixture->load(['homeTeam', 'awayTeam', 'goals']);
        $squad = fn (Team $t) => $t->players()->wherePivot('status', 'approved')->orderBy('full_name')->get();

        return view('leagues.result', [
            'mode' => 'report',
            'reporter' => $team,
            'league' => $league,
            'fixture' => $fixture,
            'homeSquad' => $squad($fixture->homeTeam),
            'awaySquad' => $squad($fixture->awayTeam),
            'goalsByPlayer' => collect(),
            'homeOwnGoals' => 0,
            'awayOwnGoals' => 0,
        ]);
    }

    public function store(Request $request, League $league, Fixture $fixture, GoalSheet $goalSheet): RedirectResponse
    {
        $team = $this->myTeamIn($fixture);

        if ($fixture->status !== Fixture::STATUS_SCHEDULED) {
            return redirect()->route('leagues.show', $league)->with('error', 'A score for this match has already been logged.');
        }

        if (! $fixture->hasKickedOff()) {
            return redirect()->route('leagues.show', $league)
                ->with('error', 'You can log the score after kick-off (' . $fixture->kickOffLabel() . ').');
        }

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

        $homeScore = (int) $validated['home_score'];
        $awayScore = (int) $validated['away_score'];
        $homeOwn = (int) ($validated['home_own_goals'] ?? 0);
        $awayOwn = (int) ($validated['away_own_goals'] ?? 0);

        // Knockout: a level score needs the team that went through (extra time / penalties).
        $winnerId = null;
        if ($league->isKnockout() && $homeScore === $awayScore) {
            $winnerId = isset($validated['winner_team_id']) ? (int) $validated['winner_team_id'] : null;
            if (! in_array($winnerId, [$fixture->home_team_id, $fixture->away_team_id], true)) {
                throw new LeagueActionException('The score is level. Choose which team advances (after extra time or penalties).');
            }
        }

        [$homeScorers, $awayScorers] = $goalSheet->validate(
            $fixture, $homeScore, $awayScore, $validated['home_goals'] ?? [], $validated['away_goals'] ?? [], $homeOwn, $awayOwn
        );

        DB::transaction(function () use ($fixture, $team, $goalSheet, $homeScore, $awayScore, $winnerId, $homeScorers, $awayScorers, $homeOwn, $awayOwn) {
            $fixture->update([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'winner_team_id' => $winnerId,
                'status' => Fixture::STATUS_PENDING_CONFIRMATION,
                'submitted_by_team_id' => $team->id,
                'dispute_reason' => null,
            ]);

            // Stored so the other team and the admin can check them; they count only once approved.
            $goalSheet->replace($fixture, $homeScorers, $homeOwn, $awayScorers, $awayOwn);
        });

        $opponent = $fixture->home_team_id === $team->id ? $fixture->awayTeam : $fixture->homeTeam;

        return redirect()->route('leagues.show', $league)
            ->with('success', 'Score sent. ' . $opponent->name . ' confirms it next, then the league admin approves it.');
    }

    /** Step 2: the other team agrees with the reported score. */
    public function confirm(League $league, Fixture $fixture): RedirectResponse
    {
        $this->assertOpponentCanAnswer($fixture);

        $fixture->update(['status' => Fixture::STATUS_PENDING_APPROVAL]);

        return redirect()->route('leagues.show', $league)
            ->with('success', 'Score confirmed. The league admin approves it next, then the standings update.');
    }

    /** Step 2 (other way): the other team disagrees. The report goes to the admin marked "Disputed". */
    public function dispute(Request $request, League $league, Fixture $fixture): RedirectResponse
    {
        $this->assertOpponentCanAnswer($fixture);

        $validated = $request->validate([
            'dispute_reason' => ['required', 'string', 'max:255'],
        ], [
            'dispute_reason.required' => 'Say what is wrong with the score, so the league admin can decide.',
        ]);

        $fixture->update([
            'status' => Fixture::STATUS_DISPUTED,
            'dispute_reason' => $validated['dispute_reason'],
        ]);

        return redirect()->route('leagues.show', $league)
            ->with('success', 'Score disputed. The league admin will check it and decide.');
    }

    /** Step 3: the league admin approves the reported score. */
    public function approve(League $league, Fixture $fixture, ResultRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manage', $league);

        if (! $fixture->hasScoreReport()) {
            return back()->with('error', 'There is no score report waiting for this match.');
        }

        $fixture->load('goals');
        $scorers = fn (int $teamId) => $fixture->goals
            ->where('team_id', $teamId)->where('is_own_goal', false)->whereNotNull('player_id')
            ->mapWithKeys(fn ($goal) => [$goal->player_id => $goal->goals])->all();
        $ownGoals = fn (int $teamId) => (int) $fixture->goals->where('team_id', $teamId)->where('is_own_goal', true)->sum('goals');

        $recorder->record(
            $fixture,
            (int) $fixture->home_score,
            (int) $fixture->away_score,
            $fixture->winner_team_id,
            $scorers($fixture->home_team_id),
            $scorers($fixture->away_team_id),
            $ownGoals($fixture->home_team_id),
            $ownGoals($fixture->away_team_id),
        );

        return back()->with('success', 'Result approved: ' . $fixture->homeTeam->name . ' ' . $fixture->home_score . ' - '
            . $fixture->away_score . ' ' . $fixture->awayTeam->name . '. ' . ($league->isKnockout() ? 'Bracket' : 'Standings') . ' updated.');
    }

    /** The league admin throws the report out: the teams log the score again. */
    public function reject(League $league, Fixture $fixture): RedirectResponse
    {
        Gate::authorize('manage', $league);

        if (! $fixture->hasScoreReport()) {
            return back()->with('error', 'There is no score report waiting for this match.');
        }

        DB::transaction(function () use ($fixture) {
            $fixture->goals()->delete();
            $fixture->update([
                'home_score' => null,
                'away_score' => null,
                'winner_team_id' => null,
                'status' => Fixture::STATUS_SCHEDULED,
                'submitted_by_team_id' => null,
                'dispute_reason' => null,
            ]);
        });

        return back()->with('success', 'Score report rejected. Either team can log the score again, or you can enter it yourself.');
    }

    /** The team the signed-in manager runs in this fixture (403 otherwise). */
    private function myTeamIn(Fixture $fixture): Team
    {
        $team = Auth::user()->managedTeams()
            ->whereIn('id', [$fixture->home_team_id, $fixture->away_team_id])
            ->first();

        abort_unless($team && $fixture->league_id !== null, 403);

        return $team;
    }

    private function assertOpponentCanAnswer(Fixture $fixture): void
    {
        $team = $this->myTeamIn($fixture);

        abort_unless(
            $fixture->status === Fixture::STATUS_PENDING_CONFIRMATION && $fixture->submitted_by_team_id !== $team->id,
            403
        );
    }
}
