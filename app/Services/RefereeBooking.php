<?php

namespace App\Services;

use App\Exceptions\RefereeActionException;
use App\Models\Fixture;
use App\Models\OfficiatingRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Officiating request rules: who can hire for a fixture, which referees are free,
 * and the request life cycle (send -> accept / decline -> cancel / withdraw).
 *
 * A booking is the fixture's referee_id. A referee is "busy" when another fixture
 * they are assigned to kicks off less than BOOKING_WINDOW_HOURS away.
 */
class RefereeBooking
{
    /**
     * League match: only the league admin. Friendly: either team's manager.
     */
    public function canManage(User $user, Fixture $fixture): bool
    {
        if ($fixture->league_id) {
            return (int) $fixture->league?->admin_id === $user->id;
        }

        return Team::whereIn('id', [$fixture->home_team_id, $fixture->away_team_id])
            ->where('manager_id', $user->id)
            ->exists();
    }

    /**
     * Fixtures the user can hire a referee for right now: scheduled, in the future,
     * no referee yet and no request waiting for an answer.
     */
    public function eligibleFixtures(User $user): Collection
    {
        $teamIds = $user->managedTeams()->pluck('id');
        $leagueIds = $user->administeredLeagues()->pluck('id');

        if ($teamIds->isEmpty() && $leagueIds->isEmpty()) {
            return collect();
        }

        return Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'scheduled')
            ->where('match_date', '>', now())
            ->whereNull('referee_id')
            ->whereDoesntHave('officiatingRequests', fn ($q) => $q->where('status', OfficiatingRequest::STATUS_PENDING))
            ->where(function ($q) use ($teamIds, $leagueIds) {
                $q->where(function ($friendly) use ($teamIds) {
                    $friendly->whereNull('league_id')
                        ->where(fn ($t) => $t->whereIn('home_team_id', $teamIds)->orWhereIn('away_team_id', $teamIds));
                })->orWhereIn('league_id', $leagueIds);
            })
            ->orderBy('match_date')
            ->limit(50)
            ->get();
    }

    /**
     * Referees (user ids) already assigned to a match kicking off within the booking window.
     */
    public function busyRefereeIds(Fixture $fixture): array
    {
        $window = OfficiatingRequest::BOOKING_WINDOW_HOURS;

        return Fixture::whereNotNull('referee_id')
            ->where('id', '!=', $fixture->id)
            ->where('status', '!=', 'declined')
            ->where('match_date', '>', $fixture->match_date->copy()->subHours($window))
            ->where('match_date', '<', $fixture->match_date->copy()->addHours($window))
            ->pluck('referee_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Conflict of interest: managers and linked squad players of both teams.
     */
    public function conflictedUserIds(Fixture $fixture): array
    {
        $teams = Team::with(['players' => fn ($q) => $q->wherePivot('status', 'approved')->whereNotNull('user_id')])
            ->whereIn('id', [$fixture->home_team_id, $fixture->away_team_id])
            ->get();

        return $teams->pluck('manager_id')
            ->merge($teams->flatMap->players->pluck('user_id'))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Everyone who cannot be requested for this fixture (busy, conflicted, the requester).
     */
    public function unavailableRefereeIds(Fixture $fixture, User $requester): array
    {
        return array_values(array_unique(array_merge(
            $this->busyRefereeIds($fixture),
            $this->conflictedUserIds($fixture),
            [$requester->id],
        )));
    }

    public function send(User $requester, Fixture $fixture, User $referee, ?string $message, string $whatsapp): OfficiatingRequest
    {
        $this->assertCanBeHiredFor($fixture);

        if ($referee->id === $requester->id) {
            throw new RefereeActionException('You cannot send an officiating request to yourself.');
        }

        $profile = $referee->refereeProfile;
        if (! $profile || ! $profile->is_available) {
            throw new RefereeActionException('This referee is not accepting requests right now.');
        }

        if (in_array($referee->id, $this->conflictedUserIds($fixture), true)) {
            throw new RefereeActionException($referee->name . ' manages or plays for one of the teams in this match, so they cannot referee it.');
        }

        if (in_array($referee->id, $this->busyRefereeIds($fixture), true)) {
            throw new RefereeActionException($referee->name . ' is already booked for another match within ' . OfficiatingRequest::BOOKING_WINDOW_HOURS . ' hours of this kick-off.');
        }

        return DB::transaction(function () use ($requester, $fixture, $referee, $message, $whatsapp) {
            // Re-check inside the transaction so two quick clicks cannot create two pending requests.
            $fixture = Fixture::lockForUpdate()->findOrFail($fixture->id);
            $this->assertCanBeHiredFor($fixture);

            return OfficiatingRequest::create([
                'fixture_id' => $fixture->id,
                'referee_id' => $referee->id,
                'requested_by' => $requester->id,
                'status' => OfficiatingRequest::STATUS_PENDING,
                'message' => $message ?: null,
                'requester_whatsapp' => $whatsapp,
            ]);
        });
    }

    public function accept(OfficiatingRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $request = OfficiatingRequest::lockForUpdate()->findOrFail($request->id);
            $fixture = Fixture::lockForUpdate()->findOrFail($request->fixture_id);

            if (! $request->isPending()) {
                throw new RefereeActionException('This request is no longer waiting for an answer.');
            }

            if ($fixture->hasKickedOff()) {
                throw new RefereeActionException('This match has already kicked off, so the request has expired.');
            }

            if ($fixture->status !== 'scheduled' || $fixture->referee_id !== null) {
                throw new RefereeActionException('This match is no longer looking for a referee.');
            }

            if (in_array((int) $request->referee_id, $this->busyRefereeIds($fixture), true)) {
                throw new RefereeActionException('You are already booked for another match within ' . OfficiatingRequest::BOOKING_WINDOW_HOURS . ' hours of this kick-off. Decline this request, or withdraw from the other match first.');
            }

            $fixture->update(['referee_id' => $request->referee_id]);
            $request->update(['status' => OfficiatingRequest::STATUS_ACCEPTED, 'responded_at' => now()]);
        });
    }

    public function decline(OfficiatingRequest $request): void
    {
        if (! $request->isPending()) {
            throw new RefereeActionException('This request is no longer waiting for an answer.');
        }

        $request->update(['status' => OfficiatingRequest::STATUS_DECLINED, 'responded_at' => now()]);
    }

    /**
     * Requester cancels a pending request, or removes an accepted referee before kick-off.
     */
    public function cancel(OfficiatingRequest $request): void
    {
        if ($request->isPending()) {
            $request->update(['status' => OfficiatingRequest::STATUS_CANCELLED, 'closed_reason' => 'Cancelled by the requester.']);

            return;
        }

        if (! $request->isAccepted()) {
            throw new RefereeActionException('This request is already closed.');
        }

        $this->closeBooking($request, OfficiatingRequest::STATUS_CANCELLED, 'Referee removed by the requester.');
    }

    /**
     * Referee pulls out of an accepted match before kick-off.
     */
    public function withdraw(OfficiatingRequest $request): void
    {
        if (! $request->isAccepted()) {
            throw new RefereeActionException('You can only withdraw from a match you accepted.');
        }

        $this->closeBooking($request, OfficiatingRequest::STATUS_WITHDRAWN, 'The referee withdrew.');
    }

    /**
     * Fixture rescheduled: release its referee and any waiting request, so the
     * requester books again for the new time. Returns how many were released.
     */
    public function releaseFixture(Fixture $fixture, string $reason): int
    {
        return DB::transaction(function () use ($fixture, $reason) {
            $released = $fixture->officiatingRequests()
                ->whereIn('status', [OfficiatingRequest::STATUS_PENDING, OfficiatingRequest::STATUS_ACCEPTED])
                ->update(['status' => OfficiatingRequest::STATUS_CANCELLED, 'closed_reason' => $reason, 'updated_at' => now()]);

            if ($fixture->referee_id !== null) {
                $fixture->update(['referee_id' => null]);
            }

            return $released;
        });
    }

    /**
     * Referee leaves the directory: answer every waiting request with "declined".
     */
    public function declineAllPending(User $referee, string $reason): void
    {
        $referee->refereeRequests()
            ->where('status', OfficiatingRequest::STATUS_PENDING)
            ->update([
                'status' => OfficiatingRequest::STATUS_DECLINED,
                'closed_reason' => $reason,
                'responded_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * Matches the referee accepted that have not kicked off yet.
     */
    public function upcomingBookingCount(User $referee): int
    {
        return Fixture::where('referee_id', $referee->id)
            ->where('match_date', '>', now())
            ->whereIn('status', ['scheduled', 'pending_confirmation'])
            ->count();
    }

    private function closeBooking(OfficiatingRequest $request, string $status, string $reason): void
    {
        DB::transaction(function () use ($request, $status, $reason) {
            $fixture = Fixture::lockForUpdate()->findOrFail($request->fixture_id);

            if ($fixture->hasKickedOff()) {
                throw new RefereeActionException('This match has already kicked off, so the booking can no longer be changed.');
            }

            if ((int) $fixture->referee_id === (int) $request->referee_id) {
                $fixture->update(['referee_id' => null]);
            }

            $request->update(['status' => $status, 'closed_reason' => $reason]);
        });
    }

    private function assertCanBeHiredFor(Fixture $fixture): void
    {
        if ($fixture->status !== 'scheduled') {
            throw new RefereeActionException('Only scheduled matches can get a referee.');
        }

        if ($fixture->hasKickedOff()) {
            throw new RefereeActionException('This match has already kicked off.');
        }

        if ($fixture->referee_id !== null) {
            throw new RefereeActionException('This match already has a referee.');
        }

        if ($fixture->officiatingRequests()->where('status', OfficiatingRequest::STATUS_PENDING)->exists()) {
            throw new RefereeActionException('A request for this match is already waiting for a referee. Wait for an answer or cancel it first.');
        }
    }
}
