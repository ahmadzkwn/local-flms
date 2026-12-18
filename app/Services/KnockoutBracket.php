<?php

namespace App\Services;

/**
 * Knockout bracket maths. Pure logic (no database).
 *
 * The bracket has `size` positions (next power of two). First-round "slots" hold two teams
 * (a real match) or one team (a BYE: that team goes straight to round 2). Byes are spread
 * evenly through the draw so they do not all land on one side.
 *
 * Slot s in round r is fed by slots 2s and 2s+1 of round r-1.
 */
class KnockoutBracket
{
    public static function size(int $teamCount): int
    {
        $size = 2;
        while ($size < $teamCount) {
            $size *= 2;
        }

        return $size;
    }

    public static function totalRounds(int $teamCount): int
    {
        return (int) log(self::size($teamCount), 2);
    }

    public static function slotsInRound(int $teamCount, int $round): int
    {
        return intdiv(self::size($teamCount), 2 ** $round);
    }

    public static function roundLabel(int $round, int $totalRounds): string
    {
        $remaining = $totalRounds - $round;

        return match ($remaining) {
            0 => 'Final',
            1 => 'Semi-Final',
            2 => 'Quarter-Final',
            default => 'Round of ' . (2 ** ($remaining + 1)),
        };
    }

    /**
     * @param  array<int, int>  $teamIds  already shuffled / seeded
     * @return array<int, array{0: int, 1: int|null}> first-round slot => [teamA, teamB or null for BYE]
     */
    public static function draw(array $teamIds): array
    {
        $teams = array_values($teamIds);
        $count = count($teams);
        $slots = intdiv(self::size($count), 2);
        $byes = self::size($count) - $count;

        $byeSlots = [];
        for ($k = 0; $k < $byes; $k++) {
            $byeSlots[intdiv($k * $slots, $byes)] = true;
        }

        $draw = [];
        $next = 0;
        for ($slot = 0; $slot < $slots; $slot++) {
            if (isset($byeSlots[$slot])) {
                $draw[$slot] = [$teams[$next++], null];
            } else {
                $draw[$slot] = [$teams[$next++], $teams[$next++]];
            }
        }

        return $draw;
    }
}
