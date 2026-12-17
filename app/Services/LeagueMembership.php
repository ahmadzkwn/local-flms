<?php

namespace App\Services;

use App\Exceptions\LeagueActionException;
use App\Models\League;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Team entry into a league: join code, public request, priority queue (waitlist),
 * approval, rejection, withdrawal and removal.
 *
 * Every change runs in a transaction with the league row locked, so two teams can
 * never take the last slot at the same time.
 */
class LeagueMembership
{
    public const PENDING = 'pending';
    public const WAITLISTED = 'waitlisted';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    /**
     * Join with a private 10-character code: straight in if a slot is free,
     * otherwise onto the priority queue.
     *
     * @return array{0: League, 1: string} league and resulting status
     */
    public function joinWithCode(User $user, string $code): array
    {
        $team = $this->managedTeam($user);
        $code = League::normalizeCode($code);

        $league = strlen($code) === League::CODE_LENGTH
            ? League::where('join_code', $code)->first()
            : null;

        if (! $league) {
            throw new LeagueActionException('That join code is not valid. Check it with the league admin. Codes are 10 letters/numbers and old codes stop working once regenerated.');
        }

        $status = DB::transaction(function () use ($league, $team) {
            $league = $this->lock($league);
            $this->ensureOpen($league);

            $existing = $this->membership($league, $team);

            if ($existing === self::APPROVED) {
                throw new LeagueActionException($team->name . ' is already in ' . $league->name . '.');
            }

            if ($existing === self::WAITLISTED) {
                throw new LeagueActionException($team->name . ' is already in the priority queue for ' . $league->name . '.');
            }

            // A join code is an invitation from the admin, so it also upgrades an
            // existing request (or a previously declined one).
            $hasSlot = $league->slotsLeft() > 0;
            $attributes = $hasSlot
                ? ['status' => self::APPROVED, 'queue_position' => null, 'source' => 'code']
                : ['status' => self::WAITLISTED, 'queue_position' => $this->nextQueuePosition($league), 'source' => 'code'];

            $existing
                ? $league->teams()->updateExistingPivot($team->id, $attributes)
                : $league->teams()->attach($team->id, $attributes);

            return $attributes['status'];
        });

        return [$league->fresh(), $status];
    }

    /**
     * Public "Request to Join" on a promoted league. The admin reviews it.
     */
    public function requestToJoin(User $user, League $league): void
    {
        $team = $this->managedTeam($user);

        if (! $league->is_public) {
            throw new LeagueActionException('This league is private. Ask the league admin for its join code.');
        }

        DB::transaction(function () use ($league, $team) {
            $league = $this->lock($league);
            $this->ensureOpen($league);

            $existing = $this->membership($league, $team);

            if ($existing === self::REJECTED) {
                throw new LeagueActionException('Your earlier request to join ' . $league->name . ' was declined. Contact the league admin for a join code.');
            }

            if ($existing !== null) {
                throw new LeagueActionException($team->name . ' has already joined or requested to join ' . $league->name . '.');
            }

            $league->teams()->attach($team->id, ['status' => self::PENDING, 'source' => 'request']);
        });
    }

    public function approve(League $league, Team $team): void
    {
        DB::transaction(function () use ($league, $team) {
            $league = $this->lock($league);
            $this->ensureOpen($league);

            if (! in_array($this->membership($league, $team), [self::PENDING, self::WAITLISTED], true)) {
                throw new LeagueActionException($team->name . ' has no pending request or queue entry to approve.');
            }

            if ($league->slotsLeft() === 0) {
                throw new LeagueActionException('All ' . $league->max_teams . ' team slots are filled. Increase the max team slots or remove a team first.');
            }

            $league->teams()->updateExistingPivot($team->id, ['status' => self::APPROVED, 'queue_position' => null]);
            $this->compactQueue($league);
        });
    }

    public function reject(League $league, Team $team): void
    {
        DB::transaction(function () use ($league, $team) {
            $league = $this->lock($league);

            if (! in_array($this->membership($league, $team), [self::PENDING, self::WAITLISTED], true)) {
                throw new LeagueActionException($team->name . ' has no pending request or queue entry to reject.');
            }

            $league->teams()->updateExistingPivot($team->id, ['status' => self::REJECTED, 'queue_position' => null]);
            $this->compactQueue($league);
        });
    }

    /**
     * Admin removes an approved team (only before fixtures exist). The next team
     * in the priority queue is promoted into the freed slot.
     *
     * @return array<int, Team> promoted teams
     */
    public function remove(League $league, Team $team): array
    {
        return DB::transaction(function () use ($league, $team) {
            $league = $this->lock($league);

            if ($league->isLocked()) {
                throw new LeagueActionException('Teams cannot be removed after fixtures are created. Reset the fixtures first.');
            }

            if ($this->membership($league, $team) !== self::APPROVED) {
                throw new LeagueActionException($team->name . ' is not an approved team in this league.');
            }

            $league->teams()->detach($team->id);

            return $this->promoteFromQueue($league);
        });
    }

    /**
     * Team manager cancels a request, leaves the queue, or withdraws before fixtures start.
     *
     * @return array<int, Team> promoted teams
     */
    public function withdraw(User $user, League $league): array
    {
        $team = $this->managedTeam($user);

        return DB::transaction(function () use ($league, $team) {
            $league = $this->lock($league);
            $existing = $this->membership($league, $team);

            if ($existing === null || $existing === self::REJECTED) {
                throw new LeagueActionException($team->name . ' is not part of this league.');
            }

            if ($existing === self::APPROVED && $league->isLocked()) {
                throw new LeagueActionException('Fixtures have already been created, so ' . $team->name . ' cannot withdraw. Contact the league admin.');
            }

            $league->teams()->detach($team->id);

            $promoted = $existing === self::APPROVED ? $this->promoteFromQueue($league) : [];
            $this->compactQueue($league);

            return $promoted;
        });
    }

    /**
     * Fill free slots from the front of the priority queue (only while registration is open).
     *
     * @return array<int, Team>
     */
    public function promoteFromQueue(League $league): array
    {
        $promoted = [];

        if (! $league->isOpen()) {
            return $promoted;
        }

        while ($league->slotsLeft() > 0) {
            $next = $league->waitlistedTeams()->first();
            if (! $next) {
                break;
            }

            $league->teams()->updateExistingPivot($next->id, ['status' => self::APPROVED, 'queue_position' => null]);
            unset($league->approved_teams_count);
            $promoted[] = $next;
        }

        $this->compactQueue($league);

        return $promoted;
    }

    public function membership(League $league, Team $team): ?string
    {
        return $league->teams()->where('teams.id', $team->id)->first()?->pivot->status;
    }

    public function managedTeam(User $user): Team
    {
        $team = $user->managedTeams()->first();

        if (! $team) {
            throw new LeagueActionException('You need to create and manage a team before joining a league.');
        }

        return $team;
    }

    private function ensureOpen(League $league): void
    {
        if (! $league->isOpen()) {
            throw new LeagueActionException($league->name . ' has already started, so it is not accepting new teams.');
        }
    }

    private function lock(League $league): League
    {
        return League::whereKey($league->id)->lockForUpdate()->firstOrFail();
    }

    private function nextQueuePosition(League $league): int
    {
        return (int) $league->teams()->wherePivot('status', self::WAITLISTED)->max('league_team.queue_position') + 1;
    }

    private function compactQueue(League $league): void
    {
        $position = 1;
        foreach ($league->waitlistedTeams()->get() as $team) {
            if ((int) $team->pivot->queue_position !== $position) {
                $league->teams()->updateExistingPivot($team->id, ['queue_position' => $position]);
            }
            $position++;
        }
    }
}
