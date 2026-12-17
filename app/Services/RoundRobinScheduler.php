<?php

namespace App\Services;

/**
 * Round-robin pairings using the circle method.
 * Pure logic (no database) so it is easy to unit test.
 */
class RoundRobinScheduler
{
    /**
     * @param  array<int, int>  $teamIds
     * @param  int  $legs  1 = single round-robin, 2 = double (home & away)
     * @return array<int, array<int, array{0: int, 1: int}>> list of rounds, each a list of [homeId, awayId]
     */
    public function rounds(array $teamIds, int $legs = 1): array
    {
        $teams = array_values(array_unique($teamIds));

        if (count($teams) < 2) {
            return [];
        }

        // Odd number of teams: add a BYE slot. Whoever is paired with it sits out that round.
        if (count($teams) % 2 === 1) {
            $teams[] = null;
        }

        $count = count($teams);
        $fixed = array_shift($teams);
        $rotating = $teams;
        $rounds = [];

        for ($round = 0; $round < $count - 1; $round++) {
            $lineup = array_merge([$fixed], $rotating);
            $pairs = [];

            for ($i = 0; $i < $count / 2; $i++) {
                $a = $lineup[$i];
                $b = $lineup[$count - 1 - $i];

                if ($a === null || $b === null) {
                    continue; // BYE
                }

                // The fixed team alternates home/away each round; the rotation already
                // alternates everyone else. Result: home games differ by at most one.
                if ($i === 0 && $round % 2 === 1) {
                    [$a, $b] = [$b, $a];
                }

                $pairs[] = [$a, $b];
            }

            $rounds[] = $pairs;

            // Rotate every team except the fixed one by one position.
            array_unshift($rotating, array_pop($rotating));
        }

        if ($legs === 2) {
            $secondLeg = array_map(
                fn (array $pairs) => array_map(fn (array $pair) => [$pair[1], $pair[0]], $pairs),
                $rounds
            );
            $rounds = array_merge($rounds, $secondLeg);
        }

        return $rounds;
    }
}
