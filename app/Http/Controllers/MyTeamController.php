<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Team;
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

        $otherTeams = $otherTeamsQuery->latest()->get();

        // Tab 2: Friendly Matches (Results, Fixture Proposals, Upcoming Fixtures, Score Verifications)
        $results = collect();
        $incomingProposals = collect();
        $outgoingProposals = collect();
        $upcomingFixtures = collect();
        $incomingVerifications = collect();
        $outgoingVerifications = collect();

        if ($myTeam) {
            $baseQuery = Fixture::with(['homeTeam', 'awayTeam'])
                ->whereNull('league_id')
                ->where(function ($q) use ($myTeam) {
                    $q->where('home_team_id', $myTeam->id)
                      ->orWhere('away_team_id', $myTeam->id);
                });

            // 1. Results (Verified completed matches)
            $results = (clone $baseQuery)
                ->where('status', 'completed')
                ->orderByDesc('match_date')
                ->get();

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
            $upcomingFixtures = (clone $baseQuery)
                ->where('status', 'scheduled')
                ->orderBy('match_date')
                ->get();

            // 4A. Score Verification - Incoming (Opponent logged score, waiting for us)
            $incomingVerifications = (clone $baseQuery)
                ->where('status', 'pending_confirmation')
                ->where('submitted_by_team_id', '!=', $myTeam->id)
                ->orderByDesc('updated_at')
                ->get();

            // 4B. Score Verification - Outgoing (We logged score, waiting for opponent)
            $outgoingVerifications = (clone $baseQuery)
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
            'outgoingVerifications'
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
        $approvedPlayers = $team->players()->wherePivot('status', 'approved')->get();
        $pendingPlayers = $team->players()->wherePivot('status', 'pending')->get();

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
            'open_for_friendlies' => $request->boolean('open_for_friendlies'),
        ]);

        return back()->with('success', 'Team details updated.');
    }

    /**
     * Delete Team.
     */
    public function destroy(Team $team, StandingsService $standings, TeamRecordService $records, LeagueMembership $membership): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);

        if ($team->crest) {
            Storage::disk('public')->delete($team->crest);
        }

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
    public function showOther(Team $team): View
    {
        $user = Auth::user();
        $myTeam = $this->resolveUserTeam($user);

        $approvedPlayers = $team->players()->wherePivot('status', 'approved')->get();

        $pastMatches = Fixture::with(['homeTeam', 'awayTeam'])
            ->where('status', 'completed')
            ->where(function ($q) use ($team) {
                $q->where('home_team_id', $team->id)
                  ->orWhere('away_team_id', $team->id);
            })
            ->orderByDesc('match_date')
            ->take(10)
            ->get();

        $alreadyMemberOrPending = false;
        if ($user->player) {
            $alreadyMemberOrPending = $team->players()
                ->where('players.id', $user->player->id)
                ->exists();
        }

        // Pending friendly proposal between my team and this team (either direction)
        $pendingProposal = ($myTeam && $myTeam->id !== $team->id)
            ? $this->pendingProposalBetween($myTeam->id, $team->id)
            : null;

        return view('teams.other-team', compact(
            'team',
            'myTeam',
            'approvedPlayers',
            'pastMatches',
            'alreadyMemberOrPending',
            'pendingProposal'
        ));
    }

    public function requestJoin(Team $team): RedirectResponse
    {
        $user = Auth::user();

        if (!$user->player) {
            return back()->with('error', 'Please create or link your Player card in Settings before requesting to join a team.');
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
     * Step 1 of Mutual Verification: Log score (moves to Incoming/Outgoing Score Verification).
     */
    public function submitScore(Request $request, Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless(
            $myTeam && ($fixture->home_team_id === $myTeam->id || $fixture->away_team_id === $myTeam->id),
            403
        );

        $validated = $request->validate([
            'home_score' => ['required', 'integer', 'min:0', 'max:50'],
            'away_score' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $fixture->update([
            'home_score' => $validated['home_score'],
            'away_score' => $validated['away_score'],
            'status' => 'pending_confirmation',
            'submitted_by_team_id' => $myTeam->id,
        ]);

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'Score submitted! Moved to Score Verification.');
    }

    /**
     * Step 2 of Mutual Verification: Opposing manager confirms score & updates W-D-L.
     */
    public function confirmScore(Fixture $fixture, TeamRecordService $records): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless(
            $myTeam
            && ($fixture->home_team_id === $myTeam->id || $fixture->away_team_id === $myTeam->id)
            && $fixture->submitted_by_team_id !== $myTeam->id
            && $fixture->status === 'pending_confirmation',
            403
        );

        DB::transaction(function () use ($fixture, $records) {
            $fixture->update(['status' => 'completed']);

            // Rebuild both teams' W-D-L from all completed matches (friendlies + leagues).
            $records->recalculate($fixture->home_team_id, $fixture->away_team_id);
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
            && ($fixture->home_team_id === $myTeam->id || $fixture->away_team_id === $myTeam->id)
            && $fixture->submitted_by_team_id !== $myTeam->id
            && $fixture->status === 'pending_confirmation',
            403
        );

        $fixture->update([
            'home_score' => null,
            'away_score' => null,
            'status' => 'scheduled',
            'submitted_by_team_id' => null,
        ]);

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