<?php

namespace App\Services;

use App\Exceptions\LeagueActionException;
use App\Models\FixtureGoal;
use App\Models\League;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates (or wipes) a league's fixtures: round-robin matchdays or a knockout draw.
 */
class FixtureGenerator
{
    public function __construct(
        private RoundRobinScheduler $scheduler,
        private KnockoutProgression $progression,
        private StandingsService $standings,
        private TeamRecordService $records,
    ) {}

    /**
     * @return int number of fixtures created
     */
    public function generate(League $league, Carbon $firstMatch, int $intervalDays, int $legs = 1, ?string $venue = null): int
    {
        return DB::transaction(function () use ($league, $firstMatch, $intervalDays, $legs, $venue) {
            $league = League::whereKey($league->id)->lockForUpdate()->firstOrFail();

            if ($league->fixtures()->exists()) {
                throw new LeagueActionException('This league already has fixtures. Reset the fixtures first if you want to generate them again.');
            }

            $teamIds = $league->approvedTeams()->pluck('teams.id')->all();

            if (count($teamIds) < League::MIN_TEAMS) {
                throw new LeagueActionException('At least 2 approved teams are needed to generate fixtures. You have ' . count($teamIds) . '.');
            }

            shuffle($teamIds); // Random draw / random fixture order
            $venue = $venue ?: $league->venue;

            $created = $league->isKnockout()
                ? $this->generateKnockout($league, $teamIds, $firstMatch, $intervalDays, $venue)
                : $this->generateRoundRobin($league, $teamIds, $firstMatch, $intervalDays, $legs, $venue);

            $league->update([
                'status' => League::STATUS_ONGOING,
                'fixtures_generated_at' => now(),
                'legs' => $league->isKnockout() ? 1 : $legs,
            ]);

            $this->standings->recalculate($league);

            return $created;
        });
    }

    /**
     * Delete every fixture (and result) so teams and settings can be changed again.
     */
    public function reset(League $league): void
    {
        DB::transaction(function () use ($league) {
            $league = League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            $fixtureIds = $league->fixtures()->pluck('id');

            $teamIds = $league->fixtures()->get(['home_team_id', 'away_team_id'])
                ->flatMap(fn ($f) => [$f->home_team_id, $f->away_team_id])
                ->unique()->all();

            $playerPairs = FixtureGoal::whereIn('fixture_id', $fixtureIds)->whereNotNull('player_id')
                ->get(['team_id', 'player_id'])
                ->map(fn ($g) => [$g->team_id, $g->player_id])->unique()->values()->all();

            FixtureGoal::whereIn('fixture_id', $fixtureIds)->delete();
            $league->fixtures()->delete();

            DB::table('league_team')->where('league_id', $league->id)->update(['draw_slot' => null]);

            $league->update(['status' => League::STATUS_OPEN, 'fixtures_generated_at' => null]);

            $this->standings->recalculate($league);
            $this->records->recalculate(...$teamIds);
            $this->records->recalculatePlayerGoals($playerPairs);
        });
    }

    private function generateRoundRobin(League $league, array $teamIds, Carbon $firstMatch, int $intervalDays, int $legs, string $venue): int
    {
        $created = 0;

        foreach ($this->scheduler->rounds($teamIds, $legs) as $index => $pairs) {
            $round = $index + 1;
            $date = $firstMatch->copy()->addDays($intervalDays * $index);

            foreach ($pairs as [$homeId, $awayId]) {
                $league->fixtures()->create([
                    'round' => $round,
                    'round_label' => 'Matchday ' . $round,
                    'home_team_id' => $homeId,
                    'away_team_id' => $awayId,
                    'match_date' => $date,
                    'venue' => $venue,
                    'status' => 'scheduled',
                ]);
                $created++;
            }
        }

        return $created;
    }

    private function generateKnockout(League $league, array $teamIds, Carbon $firstMatch, int $intervalDays, string $venue): int
    {
        $totalRounds = KnockoutBracket::totalRounds(count($teamIds));
        $created = 0;

        foreach (KnockoutBracket::draw($teamIds) as $slot => [$teamA, $teamB]) {
            DB::table('league_team')->where('league_id', $league->id)->whereIn('team_id', array_filter([$teamA, $teamB]))
                ->update(['draw_slot' => $slot]);

            if ($teamB !== null) {
                $league->fixtures()->create([
                    'round' => 1,
                    'round_label' => KnockoutBracket::roundLabel(1, $totalRounds),
                    'bracket_slot' => $slot,
                    'home_team_id' => $teamA,
                    'away_team_id' => $teamB,
                    'match_date' => $firstMatch->copy(),
                    'venue' => $venue,
                    'status' => 'scheduled',
                ]);
                $created++;
            }
        }

        // Teams with a BYE on both sides of a round-2 match play straight away.
        $before = $league->fixtures()->count();
        $this->progression->sync($league, $firstMatch->copy()->addDays($intervalDays), $intervalDays);

        return $created + ($league->fixtures()->count() - $before);
    }
}
