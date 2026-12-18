<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\FixtureGoal;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds a team's public W-D-L record (friendlies + league matches) and players'
 * goal tallies from the stored results, so corrections never leave stale numbers.
 */
class TeamRecordService
{
    public function recalculate(int ...$teamIds): void
    {
        foreach (array_unique(array_filter($teamIds)) as $teamId) {
            $record = ['wins' => 0, 'draws' => 0, 'losses' => 0];

            $fixtures = Fixture::where('status', 'completed')
                ->where(fn ($q) => $q->where('home_team_id', $teamId)->orWhere('away_team_id', $teamId))
                ->get(['home_team_id', 'away_team_id', 'home_score', 'away_score']);

            foreach ($fixtures as $fixture) {
                $for = $fixture->home_team_id === $teamId ? $fixture->home_score : $fixture->away_score;
                $against = $fixture->home_team_id === $teamId ? $fixture->away_score : $fixture->home_score;

                if ($for > $against) {
                    $record['wins']++;
                } elseif ($for < $against) {
                    $record['losses']++;
                } else {
                    $record['draws']++;
                }
            }

            Team::whereKey($teamId)->update($record);
        }
    }

    /**
     * Update player_team.goals for the given (team, player) pairs from fixture_goals.
     * Only completed matches count: a friendly score still awaiting the opponent's
     * confirmation does not add goals yet.
     *
     * @param  array<int, array{0: int, 1: int}>  $pairs  list of [teamId, playerId]
     */
    public function recalculatePlayerGoals(array $pairs): void
    {
        foreach ($pairs as [$teamId, $playerId]) {
            $goals = (int) FixtureGoal::where('team_id', $teamId)
                ->where('player_id', $playerId)
                ->where('is_own_goal', false)
                ->whereHas('fixture', fn ($q) => $q->where('status', 'completed'))
                ->sum('goals');

            DB::table('player_team')
                ->where('team_id', $teamId)
                ->where('player_id', $playerId)
                ->update(['goals' => $goals]);
        }
    }
}
