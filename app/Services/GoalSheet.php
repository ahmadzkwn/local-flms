<?php

namespace App\Services;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use App\Models\FixtureGoal;
use Illuminate\Support\Facades\DB;

/**
 * Goalscorer records for one match (league or friendly): validates the
 * scorer list against the squad and the final score, then stores it.
 * No minutes are recorded, only how many goals each player scored.
 */
class GoalSheet
{
    /**
     * Keep only approved squad players with at least one goal.
     *
     * @param  array<int|string, int|string|null>  $scorers  playerId => goals
     * @return array<int, int> playerId => goals
     */
    public function clean(int $teamId, array $scorers): array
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

    /**
     * Assigned goals (players + own goals) can never be more than the team's score.
     */
    public function assertFits(string $teamName, int $recorded, int $score): void
    {
        if ($recorded > $score) {
            throw new LeagueActionException("{$teamName}'s goalscorers add up to {$recorded}, but they only scored {$score}.");
        }
    }

    /**
     * Validate both teams' scorers against the score. Returns the cleaned lists.
     *
     * @return array{0: array<int, int>, 1: array<int, int>}
     */
    public function validate(Fixture $fixture, int $homeScore, int $awayScore, array $homeScorers, array $awayScorers, int $homeOwnGoals, int $awayOwnGoals): array
    {
        $homeScorers = $this->clean($fixture->home_team_id, $homeScorers);
        $awayScorers = $this->clean($fixture->away_team_id, $awayScorers);

        $this->assertFits($fixture->homeTeam->name, array_sum($homeScorers) + $homeOwnGoals, $homeScore);
        $this->assertFits($fixture->awayTeam->name, array_sum($awayScorers) + $awayOwnGoals, $awayScore);

        return [$homeScorers, $awayScorers];
    }

    /**
     * Replace the match's goal records with the given (already cleaned) lists.
     */
    public function replace(Fixture $fixture, array $homeScorers, int $homeOwnGoals, array $awayScorers, int $awayOwnGoals): void
    {
        $fixture->goals()->delete();
        $this->store($fixture, $fixture->home_team_id, $homeScorers, $homeOwnGoals);
        $this->store($fixture, $fixture->away_team_id, $awayScorers, $awayOwnGoals);
    }

    /**
     * [teamId, playerId] pairs that have goals in this match (to refresh tallies).
     *
     * @return array<int, array{0: int, 1: int}>
     */
    public function playerPairs(Fixture $fixture): array
    {
        return $fixture->goals()->whereNotNull('player_id')->get(['team_id', 'player_id'])
            ->map(fn ($g) => [$g->team_id, $g->player_id])->all();
    }

    private function store(Fixture $fixture, int $teamId, array $scorers, int $ownGoals): void
    {
        foreach ($scorers as $playerId => $goals) {
            FixtureGoal::create(['fixture_id' => $fixture->id, 'team_id' => $teamId, 'player_id' => $playerId, 'goals' => $goals]);
        }

        if ($ownGoals > 0) {
            FixtureGoal::create(['fixture_id' => $fixture->id, 'team_id' => $teamId, 'player_id' => null, 'is_own_goal' => true, 'goals' => $ownGoals]);
        }
    }
}
