<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Team;
use App\Services\GoalSheet;
use App\Services\TeamRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Editing or deleting a verified friendly result is mutual, like logging it:
 * one manager asks for the change and it only happens when the other accepts.
 * The request is kept on the fixture (correction + correction_by_team_id).
 */
class FriendlyResultController extends Controller
{
    public function request(Request $request, Fixture $fixture, GoalSheet $goalSheet): RedirectResponse
    {
        $team = $this->myTeamIn($fixture);

        if ($fixture->hasPendingCorrection()) {
            return $this->back('There is already a change request waiting for this result.', 'error');
        }

        $type = $request->input('type');

        if ($type === 'delete') {
            $validated = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
            $correction = ['type' => 'delete', 'reason' => $validated['reason'] ?? null];
        } elseif ($type === 'edit') {
            $validated = $request->validate([
                'home_score' => ['required', 'integer', 'min:0', 'max:50'],
                'away_score' => ['required', 'integer', 'min:0', 'max:50'],
                'home_goals' => ['nullable', 'array'],
                'home_goals.*' => ['nullable', 'integer', 'min:0', 'max:50'],
                'away_goals' => ['nullable', 'array'],
                'away_goals.*' => ['nullable', 'integer', 'min:0', 'max:50'],
                'home_own_goals' => ['nullable', 'integer', 'min:0', 'max:50'],
                'away_own_goals' => ['nullable', 'integer', 'min:0', 'max:50'],
            ]);

            $homeScore = (int) $validated['home_score'];
            $awayScore = (int) $validated['away_score'];
            $homeOwn = (int) ($validated['home_own_goals'] ?? 0);
            $awayOwn = (int) ($validated['away_own_goals'] ?? 0);

            // Same checks as logging a score: squad players only, never more goals than the score.
            [$homeScorers, $awayScorers] = $goalSheet->validate(
                $fixture, $homeScore, $awayScore, $validated['home_goals'] ?? [], $validated['away_goals'] ?? [], $homeOwn, $awayOwn
            );

            if ($homeScore === $fixture->home_score && $awayScore === $fixture->away_score
                && $this->sameGoals($fixture, $homeScorers, $awayScorers, $homeOwn, $awayOwn)) {
                return $this->back('That is the same as the current result. Change the score or the scorers first.', 'error');
            }

            $correction = [
                'type' => 'edit',
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'home_goals' => $homeScorers,
                'away_goals' => $awayScorers,
                'home_own_goals' => $homeOwn,
                'away_own_goals' => $awayOwn,
            ];
        } else {
            abort(422);
        }

        $fixture->update(['correction' => $correction, 'correction_by_team_id' => $team->id]);

        return $this->back('Change request sent to ' . $this->opponent($fixture, $team)->name . '. The result changes only if they accept.');
    }

    public function accept(Fixture $fixture, GoalSheet $goalSheet, TeamRecordService $records): RedirectResponse
    {
        $this->assertOtherTeamAnswers($fixture);
        $correction = $fixture->correction;
        $teamIds = [$fixture->home_team_id, $fixture->away_team_id];

        if ($correction['type'] === 'delete') {
            DB::transaction(function () use ($fixture, $goalSheet, $records, $teamIds) {
                $pairs = $goalSheet->playerPairs($fixture);
                $fixture->delete(); // goals go with it

                $records->recalculate(...$teamIds);
                $records->recalculatePlayerGoals($pairs);
            });

            return $this->back('Result deleted. Both teams\' records were updated.');
        }

        DB::transaction(function () use ($fixture, $goalSheet, $records, $correction, $teamIds) {
            $oldPairs = $goalSheet->playerPairs($fixture);

            // Re-check against today's squads: a scorer may have left since the request.
            [$homeScorers, $awayScorers] = $goalSheet->validate(
                $fixture, $correction['home_score'], $correction['away_score'],
                $correction['home_goals'] ?? [], $correction['away_goals'] ?? [],
                (int) ($correction['home_own_goals'] ?? 0), (int) ($correction['away_own_goals'] ?? 0),
            );

            $fixture->update([
                'home_score' => $correction['home_score'],
                'away_score' => $correction['away_score'],
                'correction' => null,
                'correction_by_team_id' => null,
            ]);
            $goalSheet->replace($fixture, $homeScorers, (int) ($correction['home_own_goals'] ?? 0), $awayScorers, (int) ($correction['away_own_goals'] ?? 0));

            $records->recalculate(...$teamIds);
            $records->recalculatePlayerGoals(array_values(array_unique(array_merge($oldPairs, $goalSheet->playerPairs($fixture)), SORT_REGULAR)));
        });

        return $this->back('Change accepted: the result is now ' . $fixture->homeTeam->name . ' ' . $fixture->home_score . ' - ' . $fixture->away_score . ' ' . $fixture->awayTeam->name . '.');
    }

    public function decline(Fixture $fixture): RedirectResponse
    {
        $this->assertOtherTeamAnswers($fixture);

        $fixture->update(['correction' => null, 'correction_by_team_id' => null]);

        return $this->back('Change request declined. The result stays as it was.');
    }

    /** The manager who asked can take the request back. */
    public function cancel(Fixture $fixture): RedirectResponse
    {
        $team = $this->myTeamIn($fixture);
        abort_unless($fixture->hasPendingCorrection() && $fixture->correction_by_team_id === $team->id, 403);

        $fixture->update(['correction' => null, 'correction_by_team_id' => null]);

        return $this->back('Change request cancelled.');
    }

    /** The signed-in user's managed team in this verified friendly (403 otherwise). */
    private function myTeamIn(Fixture $fixture): Team
    {
        $team = Auth::user()->managedTeams()
            ->whereIn('id', [$fixture->home_team_id, $fixture->away_team_id])
            ->first();

        abort_unless($team && $fixture->isFriendly() && $fixture->isCompleted(), 403);

        return $team;
    }

    private function assertOtherTeamAnswers(Fixture $fixture): void
    {
        $team = $this->myTeamIn($fixture);
        abort_unless($fixture->hasPendingCorrection() && $fixture->correction_by_team_id !== $team->id, 403);
    }

    private function opponent(Fixture $fixture, Team $team): Team
    {
        return $fixture->home_team_id === $team->id ? $fixture->awayTeam : $fixture->homeTeam;
    }

    private function sameGoals(Fixture $fixture, array $homeScorers, array $awayScorers, int $homeOwn, int $awayOwn): bool
    {
        $goals = $fixture->goals()->get();
        $current = fn (int $teamId) => $goals->where('team_id', $teamId)->where('is_own_goal', false)->whereNotNull('player_id')
            ->mapWithKeys(fn ($g) => [$g->player_id => $g->goals])->sortKeys()->all();
        $own = fn (int $teamId) => (int) $goals->where('team_id', $teamId)->where('is_own_goal', true)->sum('goals');

        ksort($homeScorers);
        ksort($awayScorers);

        return $current($fixture->home_team_id) == $homeScorers && $current($fixture->away_team_id) == $awayScorers
            && $own($fixture->home_team_id) === $homeOwn && $own($fixture->away_team_id) === $awayOwn;
    }

    private function back(string $message, string $key = 'success'): RedirectResponse
    {
        return redirect()->route('teams.index', ['tab' => 'friendlies'])->with($key, $message);
    }
}
