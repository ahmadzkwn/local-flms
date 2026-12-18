<?php

namespace App\Services;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use App\Models\FixtureGoal;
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

        $homeScorers = $this->cleanScorers($fixture->home_team_id, $homeScorers);
        $awayScorers = $this->cleanScorers($fixture->away_team_id, $awayScorers);

        $this->assertGoalsFit($fixture->homeTeam->name, array_sum($homeScorers) + $homeOwnGoals, $homeScore);
        $this->assertGoalsFit($fixture->awayTeam->name, array_sum($awayScorers) + $awayOwnGoals, $awayScore);

        if ($league->isKnockout()) {
            $this->progression->assertCanChange($fixture, $newWinner);
        }

        DB::transaction(function () use ($fixture, $homeScore, $awayScore, $winnerTeamId, $homeScorers, $awayScorers, $homeOwnGoals, $awayOwnGoals) {
            $oldPairs = $this->playerPairs($fixture);
            $fixture->goals()->delete();

            $fixture->update([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'winner_team_id' => $winnerTeamId,
                'status' => 'completed',
            ]);

            $this->storeGoals($fixture, $fixture->home_team_id, $homeScorers, $homeOwnGoals);
            $this->storeGoals($fixture, $fixture->away_team_id, $awayScorers, $awayOwnGoals);

            $this->afterChange($fixture, array_merge($oldPairs, $this->playerPairs($fixture)));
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
            $oldPairs = $this->playerPairs($fixture);
            $fixture->goals()->delete();

            $fixture->update([
                'home_score' => null,
                'away_score' => null,
                'winner_team_id' => null,
                'status' => 'scheduled',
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

    /**
     * Keep only approved squad players with at least one goal.
     *
     * @return array<int, int> playerId => goals
     */
    private function cleanScorers(int $teamId, array $scorers): array
    {
        $scorers = collect($scorers)
            ->map(fn ($goals) => (int) $goals)
            ->filter(fn (int $goals) => $goals > 0);

        if ($scorers->isEmpty()) {
            return [];
        }

        $squad = DB::table('player_team')
            ->where('team_id', $teamId)
            ->where('status', 'approved')
            ->pluck('player_id')
            ->all();

        $invalid = $scorers->keys()->diff($squad);
        if ($invalid->isNotEmpty()) {
            throw new LeagueActionException('Goalscorers must be players in the team\'s approved squad.');
        }

        return $scorers->mapWithKeys(fn ($goals, $playerId) => [(int) $playerId => $goals])->all();
    }

    private function assertGoalsFit(string $teamName, int $recorded, int $score): void
    {
        if ($recorded > $score) {
            throw new LeagueActionException("{$teamName}'s goalscorers add up to {$recorded}, but they only scored {$score}.");
        }
    }

    private function storeGoals(Fixture $fixture, int $teamId, array $scorers, int $ownGoals): void
    {
        foreach ($scorers as $playerId => $goals) {
            FixtureGoal::create(['fixture_id' => $fixture->id, 'team_id' => $teamId, 'player_id' => $playerId, 'goals' => $goals]);
        }

        if ($ownGoals > 0) {
            FixtureGoal::create(['fixture_id' => $fixture->id, 'team_id' => $teamId, 'player_id' => null, 'is_own_goal' => true, 'goals' => $ownGoals]);
        }
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function playerPairs(Fixture $fixture): array
    {
        return $fixture->goals()->whereNotNull('player_id')->get(['team_id', 'player_id'])
            ->map(fn ($g) => [$g->team_id, $g->player_id])->all();
    }
}
