<?php

namespace App\Services;

use App\Models\League;
use App\Models\Team;
use Illuminate\Support\Collection;

/**
 * Standings are always rebuilt from completed fixtures (never += / -=), so editing or
 * clearing a result always gives the exact same table as the raw fixture data.
 */
class StandingsService
{
    public function recalculate(League $league): void
    {
        $teamIds = $league->approvedTeams()->pluck('teams.id')->all();

        $stats = [];
        foreach ($teamIds as $id) {
            $stats[$id] = ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'goals_for' => 0, 'goals_against' => 0];
        }

        $fixtures = $league->fixtures()
            ->where('status', 'completed')
            ->get(['home_team_id', 'away_team_id', 'home_score', 'away_score']);

        foreach ($fixtures as $fixture) {
            $this->apply($stats, $fixture->home_team_id, $fixture->home_score, $fixture->away_score);
            $this->apply($stats, $fixture->away_team_id, $fixture->away_score, $fixture->home_score);
        }

        foreach ($stats as $teamId => $row) {
            $row['points'] = $row['won'] * $league->points_win
                + $row['drawn'] * $league->points_draw
                + $row['lost'] * $league->points_loss;

            $league->teams()->updateExistingPivot($teamId, $row);
        }
    }

    /**
     * Live table sorted by Points -> Goal Difference -> Goals For -> Team Name.
     *
     * @return Collection<int, object{position: int, team: Team, played: int, won: int, drawn: int, lost: int, goals_for: int, goals_against: int, goal_difference: int, points: int}>
     */
    public function table(League $league): Collection
    {
        return $league->approvedTeams()->get()
            ->map(fn (Team $team) => (object) [
                'team' => $team,
                'played' => (int) $team->pivot->played,
                'won' => (int) $team->pivot->won,
                'drawn' => (int) $team->pivot->drawn,
                'lost' => (int) $team->pivot->lost,
                'goals_for' => (int) $team->pivot->goals_for,
                'goals_against' => (int) $team->pivot->goals_against,
                'goal_difference' => (int) $team->pivot->goals_for - (int) $team->pivot->goals_against,
                'points' => (int) $team->pivot->points,
            ])
            ->sort(function ($a, $b) {
                return [$b->points, $b->goal_difference, $b->goals_for, strtolower($a->team->name)]
                    <=> [$a->points, $a->goal_difference, $a->goals_for, strtolower($b->team->name)];
            })
            ->values()
            ->each(function ($row, $index) {
                $row->position = $index + 1;
            });
    }

    /**
     * Keep the league status in step with its fixtures:
     * no fixtures = open, some unplayed = ongoing, everything decided = completed.
     */
    public function refreshStatus(League $league): void
    {
        $total = $league->fixtures()->count();

        if ($total === 0) {
            $status = League::STATUS_OPEN;
        } elseif ($league->isKnockout()) {
            $totalRounds = KnockoutBracket::totalRounds($league->approvedTeams()->count());
            $finalPlayed = $league->fixtures()
                ->where('round', $totalRounds)
                ->where('status', 'completed')
                ->exists();
            $status = $finalPlayed ? League::STATUS_COMPLETED : League::STATUS_ONGOING;
        } else {
            $unplayed = $league->fixtures()->where('status', '!=', 'completed')->exists();
            $status = $unplayed ? League::STATUS_ONGOING : League::STATUS_COMPLETED;
        }

        $league->update([
            'status' => $status,
            'fixtures_generated_at' => $total === 0 ? null : ($league->fixtures_generated_at ?? now()),
        ]);
    }

    private function apply(array &$stats, int $teamId, int $for, int $against): void
    {
        if (! isset($stats[$teamId])) {
            return; // Team no longer approved in this league
        }

        $stats[$teamId]['played']++;
        $stats[$teamId]['goals_for'] += $for;
        $stats[$teamId]['goals_against'] += $against;

        if ($for > $against) {
            $stats[$teamId]['won']++;
        } elseif ($for < $against) {
            $stats[$teamId]['lost']++;
        } else {
            $stats[$teamId]['drawn']++;
        }
    }
}
