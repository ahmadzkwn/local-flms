<?php

namespace App\Http\Controllers;

use App\Support\Contact;
use App\Models\Fixture;
use App\Models\Player;
use App\Models\Team;
use App\Services\GoalSheet;
use App\Services\LeagueMembership;
use App\Services\StandingsService;
use App\Services\TeamRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MyTeamController extends Controller
{
    /**
     * Main Teams Page: Tab 1 (Teams) & Tab 2 (Friendly Matches).
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $myTeam = $this->resolveUserTeam($user);
        $isManager = $myTeam && $myTeam->manager_id === $user->id;

        // Tab 1: Search & Filter Other Teams
        $otherTeamsQuery = Team::query();
        if ($myTeam) {
            $otherTeamsQuery->where('id', '!=', $myTeam->id);
        }

        if ($request->filled('team_search')) {
            $term = $request->team_search;
            $otherTeamsQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('district', 'like', "%{$term}%")
                  ->orWhere('state', 'like', "%{$term}%");
            });
        }

        if ($request->boolean('friendlies_only')) {
            $otherTeamsQuery->where('open_for_friendlies', true);
        }

        $otherTeams = $otherTeamsQuery->latest()->get();

        // Tab 2: Friendly Matches (Results, Fixture Proposals, Upcoming Fixtures, Score Verifications)
        $results = collect();
        $incomingProposals = collect();
        $outgoingProposals = collect();
        $upcomingFixtures = collect();
        $incomingVerifications = collect();
        $outgoingVerifications = collect();
        $incomingCorrections = collect();
        $outgoingCorrections = collect();

        if ($myTeam) {
            $baseQuery = Fixture::with(['homeTeam', 'awayTeam'])
                ->whereNull('league_id')
                ->where(function ($q) use ($myTeam) {
                    $q->where('home_team_id', $myTeam->id)
                      ->orWhere('away_team_id', $myTeam->id);
                });

            // 1. Results (Verified completed matches) + goalscorers for the result pop-up.
            //    Squads are loaded for the "Request a change" pop-up.
            $approvedSquad = fn ($q) => $q->wherePivot('status', 'approved')->orderBy('full_name');
            $results = (clone $baseQuery)
                ->with(['goals.player', 'correctionByTeam', 'homeTeam.players' => $approvedSquad, 'awayTeam.players' => $approvedSquad])
                ->where('status', 'completed')
                ->orderByDesc('match_date')
                ->get();

            // 1B. Change requests on verified results (edit / delete needs both managers)
            $incomingCorrections = $results->filter(fn ($f) => $f->hasPendingCorrection() && $f->correction_by_team_id !== $myTeam->id)->values();
            $outgoingCorrections = $results->filter(fn ($f) => $f->hasPendingCorrection() && $f->correction_by_team_id === $myTeam->id)->values();

            // 2A. Fixture Proposals - Incoming (Opponent proposed a friendly, waiting for our answer)
            $incomingProposals = (clone $baseQuery)
                ->where('status', 'requested')
                ->where('away_team_id', $myTeam->id)
                ->orderBy('match_date')
                ->get();

            // 2B. Fixture Proposals - Outgoing (We proposed a friendly, waiting for opponent)
            $outgoingProposals = (clone $baseQuery)
                ->where('status', 'requested')
                ->where('home_team_id', $myTeam->id)
                ->orderBy('match_date')
                ->get();

            // 3. Upcoming Fixtures (Accepted matches awaiting play / score entry)
            //    Both squads are loaded for the Log Score pop-up (goalscorers).
            $upcomingFixtures = (clone $baseQuery)
                ->with([
                    'homeTeam.players' => $approvedSquad,
                    'awayTeam.players' => $approvedSquad,
                    'referee.refereeProfile',
                    'pendingRefereeRequest.referee',
                ])
                ->where('status', 'scheduled')
                ->orderBy('match_date')
                ->get();

            // 4A. Score Verification - Incoming (Opponent logged score, waiting for us)
            $incomingVerifications = (clone $baseQuery)
                ->with('goals.player')
                ->where('status', 'pending_confirmation')
                ->where('submitted_by_team_id', '!=', $myTeam->id)
                ->orderByDesc('updated_at')
                ->get();

            // 4B. Score Verification - Outgoing (We logged score, waiting for opponent)
            $outgoingVerifications = (clone $baseQuery)
                ->with('goals.player')
                ->where('status', 'pending_confirmation')
                ->where('submitted_by_team_id', $myTeam->id)
                ->orderByDesc('updated_at')
                ->get();
        }

        return view('teams.index', compact(
            'myTeam',
            'isManager',
            'otherTeams',
            'results',
            'incomingProposals',
            'outgoingProposals',
            'upcomingFixtures',
            'incomingVerifications',
            'outgoingVerifications',
            'incomingCorrections',
            'outgoingCorrections'
        ));
    }

    /**
     * Manage Squad & Team Settings ("my-team.blade.php").
     */
    public function show(): View|RedirectResponse
    {
        $user = Auth::user();
        $team = $this->resolveUserTeam($user);

        if (!$team) {
            return redirect()->route('teams.create')
                ->with('error', 'Create a team first to manage your squad.');
        }

        $isManager = $team->manager_id === $user->id;
        $approvedPlayers = $team->players()->with('user')->wherePivot('status', 'approved')->get();
        $pendingPlayers = $team->players()->with('user')->wherePivot('status', 'pending')->get();

        return view('teams.my-team', compact(
            'team',
            'isManager',
            'approvedPlayers',
            'pendingPlayers'
        ));
    }

    /**
     * Update Team Details (with mandatory WhatsApp/Telegram).
     */
    public function update(Request $request, Team $team): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:teams,name,' . $team->id],
            'crest' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'kit_colors' => ['nullable', 'string', 'max:100'],
            'whatsapp_number' => ['nullable', 'required_without:telegram_handle', 'string', 'max:25'],
            'telegram_handle' => ['nullable', 'required_without:whatsapp_number', 'string', 'max:60'],
            'instagram_handle' => ['nullable', 'string', 'max:60'],
            'preferred_days' => ['nullable', 'string', 'max:100'],
            'home_venue' => ['nullable', 'string', 'max:150'],
            'about' => ['nullable', 'string', 'max:500'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'whatsapp_number.required_without' => 'Please provide at least a WhatsApp number or a Telegram username.',
            'telegram_handle.required_without' => 'Please provide at least a Telegram username or a WhatsApp number.',
        ]);

        if ($request->hasFile('crest')) {
            if ($team->crest) {
                Storage::disk('public')->delete($team->crest);
            }
            $team->crest = $request->file('crest')->store('crests', 'public');
        }

        if ($request->hasFile('cover_photo')) {
            if ($team->cover_photo) {
                Storage::disk('public')->delete($team->cover_photo);
            }
            $team->cover_photo = $request->file('cover_photo')->store('covers', 'public');
        } elseif ($request->boolean('remove_cover') && $team->cover_photo) {
            Storage::disk('public')->delete($team->cover_photo);
            $team->cover_photo = null;
        }

        $team->update([
            'name' => $validated['name'],
            'crest' => $team->crest,
            'district' => $validated['district'],
            'state' => $validated['state'],
            'kit_colors' => $validated['kit_colors'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'telegram_handle' => $validated['telegram_handle'] ?? null,
            'instagram_handle' => $validated['instagram_handle'] ?? null,
            'preferred_days' => $validated['preferred_days'] ?? null,
            'home_venue' => $validated['home_venue'] ?? null,
            'about' => $validated['about'] ?? null,
            'cover_photo' => $team->cover_photo,
            'open_for_friendlies' => $request->boolean('open_for_friendlies'),
            'whatsapp_visible' => $request->boolean('whatsapp_visible'),
        ]);

        return back()->with('success', 'Team details updated.');
    }

    /**
     * Delete Team.
     */
    public function destroy(Team $team, StandingsService $standings, TeamRecordService $records, LeagueMembership $membership): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);

        Storage::disk('public')->delete(array_filter([$team->crest, $team->cover_photo]));

        // Deleting the team cascades to its fixtures and league entries, so remember
        // who is affected and rebuild their tables/records afterwards.
        $leagues = $team->leagues()->get();
        $opponentIds = Fixture::where('status', 'completed')
            ->where(fn ($q) => $q->where('home_team_id', $team->id)->orWhere('away_team_id', $team->id))
            ->get(['home_team_id', 'away_team_id'])
            ->flatMap(fn ($f) => [$f->home_team_id, $f->away_team_id])
            ->reject(fn ($id) => $id === $team->id)
            ->unique()->all();

        $teamName = $team->name;
        $team->delete();

        foreach ($leagues as $league) {
            $standings->recalculate($league);
            $standings->refreshStatus($league);
            $membership->promoteFromQueue($league->fresh());
        }
        $records->recalculate(...$opponentIds);

        return redirect()->route('teams.index')
            ->with('success', 'Team "' . $teamName . '" has been deleted. You can create a new team anytime.');
    }

    /**
     * Manually add an unlinked player to the squad roster.
     */
    public function addPlayer(Request $request, Team $team): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'jersey_number' => ['nullable', 'integer', 'min:1', 'max:99'],
            'position' => ['nullable', 'in:GK,DEF,MID,FWD'],
            'dominant_foot' => ['nullable', 'in:Right,Left,Both'],
            'age' => ['nullable', 'integer', 'min:10', 'max:70'],
        ]);

        $player = Player::create([
            'full_name' => $validated['full_name'],
            'preferred_position' => $validated['position'] ?? null,
            'dominant_foot' => $validated['dominant_foot'] ?? null,
            'age' => $validated['age'] ?? null,
        ]);

        $team->players()->attach($player->id, [
            'role' => 'player',
            'jersey_number' => $validated['jersey_number'] ?? null,
            'position' => $validated['position'] ?? null,
            'status' => 'approved',
        ]);

        return back()->with('success', $player->full_name . ' added to squad! Player Link Code: ' . $player->link_code);
    }

    public function approvePlayer(Team $team, Player $player): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);
        $team->players()->updateExistingPivot($player->id, ['status' => 'approved']);
        return back()->with('success', $player->full_name . ' approved into the squad.');
    }

    public function removePlayer(Team $team, Player $player): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);
        $team->players()->detach($player->id);
        return back()->with('success', 'Player removed from squad.');
    }

    /**
     * View another team's public profile ("other-team.blade.php").
     */
    /**
     * Team profile (LinkedIn-style), seen by visitors and by the team's manager.
     */
    public function showOther(Team $team): View
    {
        $user = Auth::user();
        $myTeam = $this->resolveUserTeam($user);
        $isManager = $team->manager_id === $user->id;
        $team->load('manager');

        $approvedPlayers = $team->players()
            ->with('user')
            ->wherePivot('status', 'approved')
            ->orderByRaw("case when player_team.role = 'captain' then 0 else 1 end")
            ->orderByRaw('player_team.jersey_number is null, player_team.jersey_number')
            ->orderBy('full_name')
            ->get();

        $involving = fn ($q) => $q->where('home_team_id', $team->id)->orWhere('away_team_id', $team->id);

        $pastMatches = Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', Fixture::STATUS_COMPLETED)
            ->where($involving)
            ->orderByDesc('match_date')
            ->take(6)
            ->get();

        $upcoming = Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', Fixture::STATUS_SCHEDULED)
            ->where('match_date', '>=', now())
            ->whereNotNull('home_team_id')->whereNotNull('away_team_id')
            ->where($involving)
            ->orderBy('match_date')
            ->take(6)
            ->get();

        $leagues = $team->leagues()->wherePivot('status', 'approved')->orderByDesc('leagues.created_at')->get();
        $currentLeague = $leagues->firstWhere('status', 'ongoing') ?? $leagues->firstWhere('status', 'open');

        // Is the viewer's player card already in (or waiting to join) this squad?
        $membership = $user->player
            ? $team->players()->where('players.id', $user->player->id)->first()?->pivot->status
            : null;
        $alreadyMemberOrPending = $membership !== null;

        // Pending friendly proposal between my team and this team (either direction)
        $pendingProposal = ($myTeam && $myTeam->id !== $team->id)
            ? $this->pendingProposalBetween($myTeam->id, $team->id)
            : null;

        $teamsNear = Team::where('state', $team->state)
            ->where('id', '!=', $team->id)
            ->when($myTeam, fn ($q) => $q->where('id', '!=', $myTeam->id))
            ->orderByRaw('case when district = ? then 0 else 1 end', [(string) $team->district])
            ->orderByDesc('open_for_friendlies')
            ->orderBy('name')
            ->take(4)
            ->get();

        return view('teams.other-team', [
            'team' => $team,
            'myTeam' => $myTeam,
            'isManager' => $isManager,
            'canPropose' => $myTeam && $myTeam->id !== $team->id && $myTeam->manager_id === $user->id,
            'approvedPlayers' => $approvedPlayers,
            'pastMatches' => $pastMatches,
            'upcoming' => $upcoming,
            'nextFixture' => $upcoming->first(),
            'leagues' => $leagues,
            'currentLeague' => $currentLeague,
            'membership' => $membership,
            'alreadyMemberOrPending' => $alreadyMemberOrPending,
            'pendingProposal' => $pendingProposal,
            'teamsNear' => $teamsNear,
            'whatsappLink' => $team->whatsappLinkFor($user, $isManager ? null : 'Hi, I found ' . $team->name . ' on XI.'),
            'telegramLink' => Contact::telegram($team->telegram_handle),
            'instagramLink' => Contact::instagram($team->instagram_handle),
            'positions' => ProfileController::POSITIONS,
        ]);
    }

    public function requestJoin(Team $team): RedirectResponse
    {
        $user = Auth::user();

        if (!$user->player) {
            return back()->with('error', 'Create or link your player card on your profile before requesting to join a team.');
        }

        // Never downgrade a squad member (or repeat a request) back to "pending"
        if ($team->players()->where('players.id', $user->player->id)->exists()) {
            return back()->with('error', 'You are already in, or waiting to join, the ' . $team->name . ' squad.');
        }

        $team->players()->syncWithoutDetaching([
            $user->player->id => [
                'role' => 'player',
                'position' => $user->player->preferred_position,
                'status' => 'pending',
            ],
        ]);

        return back()->with('success', 'Join request sent to ' . $team->name . '!');
    }

    /**
     * Step 1 of a Friendly: Propose a fixture to another team (works like a friend request).
     * The fixture stays "requested" until the opponent's manager accepts it.
     */
    public function proposeFriendly(Request $request): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam, 403);

        $validated = $request->validate([
            'opponent_team_id' => ['required', 'integer', 'exists:teams,id', Rule::notIn([$myTeam->id])],
            'match_date' => ['required', 'date', 'after:now'],
            'venue' => ['nullable', 'string', 'max:150'],
        ], [
            'opponent_team_id.not_in' => 'You cannot propose a friendly against your own team.',
            'match_date.after' => 'Please pick a match date and time in the future.',
        ]);

        $opponent = Team::findOrFail($validated['opponent_team_id']);

        if ($this->pendingProposalBetween($myTeam->id, $opponent->id)) {
            return back()->with('error', 'There is already a pending fixture proposal between your team and ' . $opponent->name . '.');
        }

        Fixture::create([
            'league_id' => null,
            'home_team_id' => $myTeam->id,          // Proposing team
            'away_team_id' => $opponent->id,         // Receiving team (must accept)
            'match_date' => $validated['match_date'],
            'venue' => $validated['venue'] ?: ($myTeam->district . ', ' . $myTeam->state),
            'status' => 'requested',
        ]);

        // TODO: Notify the opponent's manager once Notifications are built.

        return back()->with('success', 'Fixture proposal sent to ' . $opponent->name . '! It will appear in Upcoming Fixtures once they accept.');
    }

    /**
     * Step 2 of a Friendly: Receiving manager accepts the proposal -> Upcoming Fixtures.
     */
    public function acceptProposal(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && is_null($fixture->league_id) && $fixture->away_team_id === $myTeam->id, 403);

        if ($fixture->status !== 'requested') {
            return back()->with('error', 'This fixture proposal is no longer pending.');
        }

        if ($fixture->match_date->isPast()) {
            return back()->with('error', 'The proposed match date has already passed. Decline it and ask the other team for a new date.');
        }

        $fixture->update(['status' => 'scheduled']);

        return back()->with('success', 'Fixture accepted! vs ' . $fixture->homeTeam->name . ' added to Upcoming Fixtures.');
    }

    /**
     * Receiving manager declines the proposal.
     */
    public function declineProposal(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && is_null($fixture->league_id) && $fixture->away_team_id === $myTeam->id, 403);

        if ($fixture->status !== 'requested') {
            return back()->with('error', 'This fixture proposal is no longer pending.');
        }

        // Kept as "declined" (not deleted) so the upcoming Notifications feature can inform the proposer.
        $fixture->update(['status' => 'declined']);

        return back()->with('success', 'Fixture proposal from ' . $fixture->homeTeam->name . ' declined.');
    }

    /**
     * Proposing manager withdraws a proposal that has not been answered yet.
     */
    public function cancelProposal(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && is_null($fixture->league_id) && $fixture->home_team_id === $myTeam->id, 403);

        if ($fixture->status !== 'requested') {
            return back()->with('error', 'This fixture proposal is no longer pending.');
        }

        $opponentName = $fixture->awayTeam->name;
        $fixture->delete();

        return back()->with('success', 'Fixture proposal to ' . $opponentName . ' cancelled.');
    }

    /**
     * Step 1 of Mutual Verification: Log score + goalscorers (from the Log Score pop-up).
     * Moves the match to Incoming/Outgoing Score Verification. Only allowed after kick-off.
     */
    public function submitScore(Request $request, Fixture $fixture, GoalSheet $goalSheet): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && is_null($fixture->league_id) && $fixture->involves($myTeam->id), 403);

        if ($fixture->status !== 'scheduled') {
            return back()->with('error', 'This match is not waiting for a score any more.');
        }

        if (! $fixture->hasKickedOff()) {
            return back()->with('error', 'You can log the score after kick-off (' . $fixture->kickOffLabel() . ').');
        }

        $validated = $request->validate([
            'home_score' => ['required', 'integer', 'min:0', 'max:50'],
            'away_score' => ['required', 'integer', 'min:0', 'max:50'],
            'home_goals' => ['nullable', 'array'],
            'home_goals.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'away_goals' => ['nullable', 'array'],
            'away_goals.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'home_own_goals' => ['nullable', 'integer', 'min:0', 'max:50'],
            'away_own_goals' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $homeScore = (int) $validated['home_score'];
        $awayScore = (int) $validated['away_score'];
        $homeOwn = (int) ($validated['home_own_goals'] ?? 0);
        $awayOwn = (int) ($validated['away_own_goals'] ?? 0);

        // Scorers must be squad players and cannot add up to more than the score.
        [$homeScorers, $awayScorers] = $goalSheet->validate(
            $fixture, $homeScore, $awayScore, $validated['home_goals'] ?? [], $validated['away_goals'] ?? [], $homeOwn, $awayOwn
        );

        DB::transaction(function () use ($fixture, $myTeam, $goalSheet, $homeScore, $awayScore, $homeScorers, $awayScorers, $homeOwn, $awayOwn) {
            $fixture->update([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'status' => 'pending_confirmation',
                'submitted_by_team_id' => $myTeam->id,
            ]);

            // Stored now so the opponent can check them; they only count once confirmed.
            $goalSheet->replace($fixture, $homeScorers, $homeOwn, $awayScorers, $awayOwn);
        });

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'Score submitted! Waiting for ' . ($fixture->home_team_id === $myTeam->id ? $fixture->awayTeam->name : $fixture->homeTeam->name) . ' to confirm it in Score Verification.');
    }

    /**
     * Step 2 of Mutual Verification: Opposing manager confirms score & updates W-D-L + player goals.
     */
    public function confirmScore(Fixture $fixture, TeamRecordService $records, GoalSheet $goalSheet): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless(
            $myTeam
            && is_null($fixture->league_id)
            && $fixture->involves($myTeam->id)
            && $fixture->submitted_by_team_id !== $myTeam->id
            && $fixture->status === 'pending_confirmation',
            403
        );

        if (! $fixture->hasKickedOff()) {
            return back()->with('error', 'This match has not kicked off yet (' . $fixture->kickOffLabel() . '). Dispute the score so it can be logged after the match.');
        }

        DB::transaction(function () use ($fixture, $records, $goalSheet) {
            $fixture->update(['status' => 'completed']);

            // Rebuild both teams' W-D-L from all completed matches (friendlies + leagues)
            // and the goal tallies of everyone who scored in this match.
            $records->recalculate($fixture->home_team_id, $fixture->away_team_id);
            $records->recalculatePlayerGoals($goalSheet->playerPairs($fixture));
        });

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'Match result verified and moved to Results!');
    }

    /**
     * Dispute/Reject an incorrect score report so it returns to Upcoming Fixtures.
     */
    public function disputeScore(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless(
            $myTeam
            && is_null($fixture->league_id)
            && $fixture->involves($myTeam->id)
            && $fixture->submitted_by_team_id !== $myTeam->id
            && $fixture->status === 'pending_confirmation',
            403
        );

        DB::transaction(function () use ($fixture) {
            $fixture->goals()->delete();
            $fixture->update([
                'home_score' => null,
                'away_score' => null,
                'status' => 'scheduled',
                'submitted_by_team_id' => null,
            ]);
        });

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'Score disputed. Returned to Upcoming Fixtures for re-entry.');
    }

    /**
     * Find a still-pending friendly proposal between two teams, in either direction.
     */
    private function pendingProposalBetween(int $teamId, int $otherTeamId): ?Fixture
    {
        return Fixture::whereNull('league_id')
            ->where('status', 'requested')
            ->where(function ($q) use ($teamId, $otherTeamId) {
                $q->where(function ($pair) use ($teamId, $otherTeamId) {
                    $pair->where('home_team_id', $teamId)->where('away_team_id', $otherTeamId);
                })->orWhere(function ($pair) use ($teamId, $otherTeamId) {
                    $pair->where('home_team_id', $otherTeamId)->where('away_team_id', $teamId);
                });
            })
            ->first();
    }

    private function resolveUserTeam($user): ?Team
    {
        $team = $user->managedTeams()->first();

        if (!$team && $user->player) {
            $team = $user->player->teams()
                ->wherePivot('status', 'approved')
                ->first();
        }

        return $team;
    }
}