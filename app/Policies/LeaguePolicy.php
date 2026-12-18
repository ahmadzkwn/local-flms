<?php

namespace App\Policies;

use App\Models\League;
use App\Models\User;

class LeaguePolicy
{
    /**
     * Promoted leagues are public. Private ones are visible to their admin and to
     * teams that are part of them (joined, requested or queued).
     */
    public function view(User $user, League $league): bool
    {
        if ($league->is_public || $league->isAdministeredBy($user)) {
            return true;
        }

        $teamIds = $user->managedTeams()->pluck('id');

        if ($user->player) {
            $teamIds = $teamIds->merge(
                $user->player->teams()->wherePivot('status', 'approved')->pluck('teams.id')
            );
        }

        return $league->teams()
            ->whereIn('teams.id', $teamIds)
            ->wherePivot('status', '!=', 'rejected')
            ->exists();
    }

    /**
     * Only the League Admin (creator) can change settings, codes, teams, fixtures and scores.
     */
    public function manage(User $user, League $league): bool
    {
        return $league->isAdministeredBy($user);
    }
}
