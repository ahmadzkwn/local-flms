<?php

namespace App\Services;

use App\Exceptions\LeagueActionException;
use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Moves winners through a knockout bracket.
 *
 * A later-round fixture is created as soon as both of its feeder slots have a winner
 * (a played match, or a first-round BYE). If a result is cleared or changed before the
 * next match is played, that next fixture is updated or removed to match.
 */
class KnockoutProgression
{
    public const DEFAULT_INTERVAL_DAYS = 7;

    /**
     * Create, update or remove later-round fixtures so they match the current results.
     */
    public function sync(League $league, ?Carbon $fallbackDate = null, int $intervalDays = self::DEFAULT_INTERVAL_DAYS): void
    {
        $teamCount = $league->approvedTeams()->count();
        $totalRounds = KnockoutBracket::totalRounds($teamCount);
        $fixtures = $this->fixturesBySlot($league);
        $byeTeams = $this->byeTeams($league);

        for ($round = 2; $round <= $totalRounds; $round++) {
            for ($slot = 0; $slot < KnockoutBracket::slotsInRound($teamCount, $round); $slot++) {
                $homeId = $this->feederWinner($fixtures, $byeTeams, $round - 1, $slot * 2);
                $awayId = $this->feederWinner($fixtures, $byeTeams, $round - 1, $slot * 2 + 1);
                $existing = $fixtures->get("{$round}-{$slot}");

                if ($existing?->isCompleted() || $existing?->hasScoreReport()) {
                    continue; // Played (or a score was logged): never rewritten (changes are blocked by assertCanChange)
                }

                if ($homeId && $awayId) {
                    if (! $existing) {
                        $existing = $league->fixtures()->create([
                            'round' => $round,
                            'round_label' => KnockoutBracket::roundLabel($round, $totalRounds),
                            'bracket_slot' => $slot,
                            'home_team_id' => $homeId,
                            'away_team_id' => $awayId,
                            'match_date' => $this->nextDate($fixtures, $round - 1, $slot, $fallbackDate, $intervalDays),
                            'venue' => $league->venue,
                            'status' => 'scheduled',
                        ]);
                        $fixtures->put("{$round}-{$slot}", $existing);
                    } elseif ($existing->home_team_id !== $homeId || $existing->away_team_id !== $awayId) {
                        $existing->update(['home_team_id' => $homeId, 'away_team_id' => $awayId]);
                    }
                } elseif ($existing) {
                    $existing->delete();
                    $fixtures->forget("{$round}-{$slot}");
                }
            }
        }
    }

    /**
     * Block a result change that would alter who advanced after the next round was already played.
     */
    public function assertCanChange(Fixture $fixture, ?int $newWinnerId): void
    {
        $league = $fixture->league;
        $totalRounds = KnockoutBracket::totalRounds($league->approvedTeams()->count());

        if ($fixture->round === null || $fixture->round >= $totalRounds) {
            return;
        }

        $next = $league->fixtures()
            ->where('round', $fixture->round + 1)
            ->where('bracket_slot', intdiv($fixture->bracket_slot, 2))
            ->first();

        if ($next?->isCompleted() && $fixture->winnerId() !== $newWinnerId) {
            throw new LeagueActionException('The ' . $next->round_label . ' that follows this match has already been played. Clear that result first before changing who advanced here.');
        }

        if ($next?->hasScoreReport() && $fixture->winnerId() !== $newWinnerId) {
            throw new LeagueActionException('A score has already been logged for the ' . $next->round_label . ' that follows this match. Reject that score report first before changing who advanced here.');
        }
    }

    /**
     * Bracket structure for display: rounds -> matches with teams or placeholders.
     *
     * @return array<int, array{round: int, label: string, matches: array<int, array<string, mixed>>}>
     */
    public function bracket(League $league): array
    {
        $teams = $league->approvedTeams()->get()->keyBy('id');
        $teamCount = $teams->count();

        if ($teamCount < 2 || $teams->whereNotNull('pivot.draw_slot')->isEmpty()) {
            return [];
        }

        $totalRounds = KnockoutBracket::totalRounds($teamCount);
        $fixtures = $this->fixturesBySlot($league);
        $byeTeams = $this->byeTeams($league);
        $rounds = [];

        for ($round = 1; $round <= $totalRounds; $round++) {
            $label = KnockoutBracket::roundLabel($round, $totalRounds);
            $previousLabel = $round > 1 ? KnockoutBracket::roundLabel($round - 1, $totalRounds) : null;
            $matches = [];

            for ($slot = 0; $slot < KnockoutBracket::slotsInRound($teamCount, $round); $slot++) {
                $fixture = $fixtures->get("{$round}-{$slot}");
                $match = ['slot' => $slot, 'fixture' => $fixture, 'home' => null, 'away' => null, 'home_label' => null, 'away_label' => null, 'is_bye' => false];

                if ($fixture) {
                    $match['home'] = $teams->get($fixture->home_team_id) ?? $fixture->homeTeam;
                    $match['away'] = $teams->get($fixture->away_team_id) ?? $fixture->awayTeam;
                } elseif ($round === 1) {
                    $match['home'] = $teams->get($byeTeams[$slot] ?? 0);
                    $match['away_label'] = 'BYE';
                    $match['is_bye'] = true;
                } else {
                    foreach (['home' => $slot * 2, 'away' => $slot * 2 + 1] as $side => $feederSlot) {
                        $winnerId = $this->feederWinner($fixtures, $byeTeams, $round - 1, $feederSlot);
                        $match[$side] = $winnerId ? $teams->get($winnerId) : null;
                        $match[$side . '_label'] = 'Winner of ' . $previousLabel . ' ' . ($feederSlot + 1);
                    }
                }

                $matches[] = $match;
            }

            $rounds[] = ['round' => $round, 'label' => $label, 'matches' => $matches];
        }

        return $rounds;
    }

    /**
     * @return Collection<string, Fixture> keyed "round-slot"
     */
    private function fixturesBySlot(League $league): Collection
    {
        return $league->fixtures()
            ->with(['homeTeam', 'awayTeam'])
            ->whereNotNull('bracket_slot')
            ->get()
            ->keyBy(fn (Fixture $f) => "{$f->round}-{$f->bracket_slot}");
    }

    /**
     * First-round slots that contain a single team (BYE) => that team's id.
     *
     * @return array<int, int>
     */
    private function byeTeams(League $league): array
    {
        $bySlot = [];
        foreach ($league->approvedTeams()->get() as $team) {
            if ($team->pivot->draw_slot !== null) {
                $bySlot[(int) $team->pivot->draw_slot][] = $team->id;
            }
        }

        return collect($bySlot)
            ->filter(fn (array $ids) => count($ids) === 1)
            ->map(fn (array $ids) => $ids[0])
            ->all();
    }

    private function feederWinner(Collection $fixtures, array $byeTeams, int $round, int $slot): ?int
    {
        $fixture = $fixtures->get("{$round}-{$slot}");

        if ($fixture) {
            return $fixture->winnerId();
        }

        return $round === 1 ? ($byeTeams[$slot] ?? null) : null;
    }

    private function nextDate(Collection $fixtures, int $feederRound, int $slot, ?Carbon $fallbackDate, int $intervalDays): Carbon
    {
        $dates = collect([$fixtures->get("{$feederRound}-" . ($slot * 2)), $fixtures->get("{$feederRound}-" . ($slot * 2 + 1))])
            ->filter()
            ->map(fn (Fixture $f) => $f->match_date);

        if ($dates->isNotEmpty()) {
            return $dates->max()->copy()->addDays($intervalDays);
        }

        return ($fallbackDate ?? now()->addDays($intervalDays))->copy();
    }
}
