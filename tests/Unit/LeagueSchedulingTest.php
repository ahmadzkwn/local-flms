<?php

namespace Tests\Unit;

use App\Services\KnockoutBracket;
use App\Services\RoundRobinScheduler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LeagueSchedulingTest extends TestCase
{
    public static function teamCounts(): array
    {
        return array_map(fn ($n) => [$n], [2, 3, 4, 5, 6, 7, 8, 11, 16, 32]);
    }

    #[DataProvider('teamCounts')]
    public function test_round_robin_pairs_every_team_once_per_leg_without_clashes(int $teams): void
    {
        foreach ([1, 2] as $legs) {
            $rounds = (new RoundRobinScheduler())->rounds(range(1, $teams), $legs);
            $evenTeams = $teams + $teams % 2;

            $this->assertCount(($evenTeams - 1) * $legs, $rounds);

            $pairs = [];
            $homeGames = array_fill(1, $teams, 0);

            foreach ($rounds as $round) {
                $seen = [];
                foreach ($round as [$home, $away]) {
                    $this->assertNotSame($home, $away);
                    $this->assertArrayNotHasKey($home, $seen, 'Team plays twice in one round');
                    $this->assertArrayNotHasKey($away, $seen, 'Team plays twice in one round');
                    $seen[$home] = $seen[$away] = true;
                    $pairs[] = min($home, $away) . '-' . max($home, $away);
                    $homeGames[$home]++;
                }
            }

            $counts = array_count_values($pairs);
            $this->assertCount($teams * ($teams - 1) / 2, $counts, 'Every pair must meet');
            $this->assertSame([$legs], array_values(array_unique($counts)), 'Each pair meets once per leg');

            // Home games are spread fairly (single: differ by at most one; double: equal).
            $this->assertLessThanOrEqual($legs === 2 ? 0 : 1, max($homeGames) - min($homeGames));
        }
    }

    public function test_round_robin_needs_two_teams(): void
    {
        $this->assertSame([], (new RoundRobinScheduler())->rounds([7]));
    }

    public function test_knockout_sizes_labels_and_rounds(): void
    {
        $this->assertSame(8, KnockoutBracket::size(5));
        $this->assertSame(2, KnockoutBracket::size(2));
        $this->assertSame(32, KnockoutBracket::size(32));
        $this->assertSame(3, KnockoutBracket::totalRounds(6));
        $this->assertSame('Quarter-Final', KnockoutBracket::roundLabel(1, 3));
        $this->assertSame('Semi-Final', KnockoutBracket::roundLabel(2, 3));
        $this->assertSame('Final', KnockoutBracket::roundLabel(3, 3));
        $this->assertSame('Round of 16', KnockoutBracket::roundLabel(1, 4));
        $this->assertSame('Round of 32', KnockoutBracket::roundLabel(1, 5));
    }

    #[DataProvider('teamCounts')]
    public function test_knockout_draw_places_every_team_once_with_spread_byes(int $teams): void
    {
        $draw = KnockoutBracket::draw(range(1, $teams));
        $placed = [];
        $byes = 0;

        foreach ($draw as [$a, $b]) {
            $this->assertNotNull($a, 'Every first-round slot has at least one team');
            $placed[] = $a;
            $b === null ? $byes++ : $placed[] = $b;
        }

        sort($placed);
        $this->assertSame(range(1, $teams), $placed);
        $this->assertSame(KnockoutBracket::size($teams) - $teams, $byes);
        $this->assertCount(KnockoutBracket::size($teams) / 2, $draw);
    }
}
