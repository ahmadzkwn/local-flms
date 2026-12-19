<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\OfficiatingRequest;
use App\Models\RefereeProfile;
use App\Models\User;
use App\Services\RefereeBooking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Referees page: Tab 1 Referee Directory (managers / league admins hire),
 * Tab 2 My Referee Profile (or "Become a Referee" before registering).
 */
class RefereeController extends Controller
{
    private const NEARBY_LIMIT = 10;
    private const PER_PAGE = 12;

    public function index(Request $request, RefereeBooking $booking): View
    {
        $user = Auth::user();
        $tab = $request->query('tab') === 'profile' ? 'profile' : 'directory';
        $myProfile = $user->refereeProfile;

        $data = [
            'tab' => $tab,
            'myProfile' => $myProfile,
            'incomingCount' => $myProfile ? $user->refereeRequests()->open()->count() : 0,
        ];

        $data += $tab === 'profile'
            ? $this->profileTab($user, $myProfile)
            : $this->directoryTab($request, $user, $booking);

        return view('referees.index', $data);
    }

    /**
     * Public referee profile.
     */
    public function show(RefereeProfile $referee, RefereeBooking $booking): View
    {
        $user = Auth::user();
        $referee->load('user')->loadCount(['assignedFixtures as matches_refereed' => fn ($q) => $q->where('status', 'completed')]);

        $recentMatches = Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->where('referee_id', $referee->user_id)
            ->where('status', 'completed')
            ->orderByDesc('match_date')
            ->limit(5)
            ->get();

        // Contact details are only shown once this referee accepted one of the viewer's requests.
        $booked = OfficiatingRequest::with(['fixture.homeTeam', 'fixture.awayTeam'])
            ->where('referee_id', $referee->user_id)
            ->where('requested_by', $user->id)
            ->where('status', OfficiatingRequest::STATUS_ACCEPTED)
            ->whereHas('fixture', fn ($q) => $q->where('match_date', '>', now()->subDay()))
            ->latest()
            ->first();

        return view('referees.show', [
            'referee' => $referee,
            'isOwn' => (int) $referee->user_id === $user->id,
            'recentMatches' => $recentMatches,
            'booked' => $booked,
            'hiringFixtures' => $booking->eligibleFixtures($user),
            'defaultWhatsapp' => $this->defaultWhatsapp($user),
        ]);
    }

    private function directoryTab(Request $request, User $user, RefereeBooking $booking): array
    {
        $hiringFixtures = $booking->eligibleFixtures($user);
        $hiringFor = $request->filled('fixture')
            ? $hiringFixtures->firstWhere('id', (int) $request->query('fixture'))
            : null;

        // Hiring for a fixture hides referees who are booked at that time or linked to either team.
        $excluded = $hiringFor ? $booking->unavailableRefereeIds($hiringFor, $user) : [$user->id];

        $fixtureState = $hiringFor ? ($hiringFor->league?->state ?: $hiringFor->homeTeam->state) : null;
        $requestedState = (string) $request->query('state', '');

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            // No state chosen yet: use the fixture's state. "All states" (empty) is respected.
            'state' => $request->has('state')
                ? (in_array($requestedState, RefereeProfile::STATES, true) ? $requestedState : '')
                : (in_array($fixtureState, RefereeProfile::STATES, true) ? $fixtureState : ''),
            'district' => trim((string) $request->query('district', '')),
            'min_class' => in_array($request->query('min_class'), RefereeProfile::CLASSES, true) ? $request->query('min_class') : '',
            'verified_only' => $request->boolean('verified_only'),
            'include_uncertified' => $request->boolean('include_uncertified'),
        ];

        $base = function () use ($excluded, $filters): Builder {
            return RefereeProfile::query()
                ->listed()
                ->with('user')
                ->withMatchesRefereed()
                ->whereNotIn('user_id', $excluded)
                // Credential filter: certified officials only unless the hirer opts in.
                ->when(! $filters['include_uncertified'], fn ($q) => $q->where('fam_class', '!=', RefereeProfile::UNCERTIFIED));
        };

        $homeState = $this->homeState($user);
        $nearby = $homeState
            ? $base()->where('coverage_state', $homeState)->directoryOrder()->limit(self::NEARBY_LIMIT)->get()
            : collect();

        $browse = $base()
            ->when($filters['search'] !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . $filters['search'] . '%')))
            ->when($filters['state'] !== '', fn ($q) => $q->where('coverage_state', $filters['state']))
            ->when($filters['district'] !== '', fn ($q) => $q->where('coverage_district', 'like', '%' . $filters['district'] . '%'))
            ->when($filters['min_class'] !== '', fn ($q) => $q->minimumClass($filters['min_class']))
            ->when($filters['verified_only'], fn ($q) => $q->where('verification_status', RefereeProfile::STATUS_VERIFIED))
            ->directoryOrder()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('browse');

        $sentRequests = $user->sentRefereeRequests()
            ->with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league', 'referee.refereeProfile'])
            ->whereHas('fixture', fn ($q) => $q->where('match_date', '>', now()->subDays(7)))
            ->latest()
            ->limit(20)
            ->get();

        return [
            'hiringFixtures' => $hiringFixtures,
            'hiringFor' => $hiringFor,
            'homeState' => $homeState,
            'nearby' => $nearby,
            'browse' => $browse,
            'filters' => $filters,
            'sentRequests' => $sentRequests,
            'defaultWhatsapp' => $this->defaultWhatsapp($user),
        ];
    }

    private function profileTab(User $user, ?RefereeProfile $profile): array
    {
        if (! $profile) {
            return [];
        }

        $profile->loadCount(['assignedFixtures as matches_refereed' => fn ($q) => $q->where('status', 'completed')]);

        $withFixture = ['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league', 'requester'];
        $byKickOff = fn ($requests) => $requests->sortBy(fn ($r) => $r->fixture->match_date)->values();

        $incoming = $byKickOff($user->refereeRequests()->open()->with($withFixture)->get());

        $upcoming = $byKickOff($user->refereeRequests()
            ->where('status', OfficiatingRequest::STATUS_ACCEPTED)
            ->whereHas('fixture', fn ($q) => $q->where('match_date', '>', now()))
            ->with($withFixture)
            ->get());

        // Closed in the last 30 days (declined, cancelled, withdrawn, expired), so changes are visible.
        $history = $user->refereeRequests()
            ->with($withFixture)
            ->where('updated_at', '>', now()->subDays(30))
            ->where(function ($q) {
                $q->whereIn('status', [OfficiatingRequest::STATUS_DECLINED, OfficiatingRequest::STATUS_CANCELLED, OfficiatingRequest::STATUS_WITHDRAWN])
                    ->orWhere(fn ($p) => $p->where('status', OfficiatingRequest::STATUS_PENDING)
                        ->whereHas('fixture', fn ($f) => $f->where('match_date', '<=', now())));
            })
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $pastMatches = Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->where('referee_id', $user->id)
            ->where('match_date', '<=', now())
            ->orderByDesc('match_date')
            ->limit(10)
            ->get();

        return compact('incoming', 'upcoming', 'history', 'pastMatches');
    }

    /**
     * State for "Referees in {state}": the user's own, else their team's.
     */
    private function homeState(User $user): ?string
    {
        $state = $user->state
            ?: $user->managedTeams()->value('state')
            ?: $user->player?->teams()->wherePivot('status', 'approved')->value('teams.state');

        return in_array($state, RefereeProfile::STATES, true) ? $state : null;
    }

    private function defaultWhatsapp(User $user): string
    {
        return (string) ($user->whatsapp_number ?: $user->managedTeams()->value('whatsapp_number'));
    }
}
