<?php

namespace App\Services;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use Illuminate\Support\Facades\DB;

/**
 * Saves a league match result + goalscorers in one transaction, then rebuilds
 * standings, knockout progression, team records and player goal tallies.
 */
class ResultRecorder
{
    public function __construct(
        private StandingsService $standings,
        private KnockoutProgression $progression,
        private TeamRecordService $records,
        private GoalSheet $goalSheet,
    ) {}

    /**
     * @param  array<int|string, int|string|null>  $homeScorers  playerId => goals
     * @param  array<int|string, int|string|null>  $awayScorers  playerId => goals
     */
    public function record(
        Fixture $fixture,
        int $homeScore,
        int $awayScore,
        ?int $winnerTeamId = null,
        array $homeScorers = [],
        array $awayScorers = [],
        int $homeOwnGoals = 0,
        int $awayOwnGoals = 0,
    ): void {
        $league = $fixture->league;

        // A new result needs the match to have started; an existing result can always be corrected.
        if (! $fixture->isCompleted() && ! $fixture->hasKickedOff()) {
            throw new LeagueActionException('This match has not kicked off yet (' . $fixture->kickOffLabel() . '). You can enter the result after kick-off, or reschedule it if it was played earlier.');
        }

        // Knockout: a level score needs an explicitly chosen winner (extra time / penalties).
        if ($league->isKnockout() && $homeScore === $awayScore) {
            if (! in_array($winnerTeamId, [$fixture->home_team_id, $fixture->away_team_id], true)) {
                throw new LeagueActionException('The score is level. Choose which team advances (after extra time or penalties).');
            }
            $newWinner = $winnerTeamId;
        } else {
            $winnerTeamId = null;
            $newWinner = $homeScore > $awayScore ? $fixture->home_team_id : ($awayScore > $homeScore ? $fixture->away_team_id : null);
        }

        [$homeScorers, $awayScorers] = $this->goalSheet->validate(
            $fixture, $homeScore, $awayScore, $homeScorers, $awayScorers, $homeOwnGoals, $awayOwnGoals
        );

        if ($league->isKnockout()) {
            $this->progression->assertCanChange($fixture, $newWinner);
        }

        DB::transaction(function () use ($fixture, $homeScore, $awayScore, $winnerTeamId, $homeScorers, $awayScorers, $homeOwnGoals, $awayOwnGoals) {
            $oldPairs = $this->goalSheet->playerPairs($fixture);

            $fixture->update([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'winner_team_id' => $winnerTeamId,
                'status' => 'completed',
                'dispute_reason' => null,
            ]);

            $this->goalSheet->replace($fixture, $homeScorers, $homeOwnGoals, $awayScorers, $awayOwnGoals);

            $this->afterChange($fixture, array_merge($oldPairs, $this->goalSheet->playerPairs($fixture)));
        });
    }

    /**
     * Remove a recorded result so the match goes back to "scheduled".
     */
    public function clear(Fixture $fixture): void
    {
        if ($fixture->league->isKnockout()) {
            $this->progression->assertCanChange($fixture, null);
        }

        DB::transaction(function () use ($fixture) {
            $oldPairs = $this->goalSheet->playerPairs($fixture);
            $fixture->goals()->delete();

            $fixture->update([
                'home_score' => null,
                'away_score' => null,
                'winner_team_id' => null,
                'status' => 'scheduled',
                'submitted_by_team_id' => null,
                'dispute_reason' => null,
            ]);

            $this->afterChange($fixture, $oldPairs);
        });
    }

    private function afterChange(Fixture $fixture, array $playerPairs): void
    {
        $league = $fixture->league->fresh();

        $this->standings->recalculate($league);

        if ($league->isKnockout()) {
            $this->progression->sync($league);
        }

        $this->standings->refreshStatus($league);
        $this->records->recalculate($fixture->home_team_id, $fixture->away_team_id);
        $this->records->recalculatePlayerGoals(array_values(array_unique($playerPairs, SORT_REGULAR)));
    }
}
