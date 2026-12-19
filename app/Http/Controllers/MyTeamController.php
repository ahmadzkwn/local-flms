<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Team;
use App\Services\GoalSheet;
use App\Services\LeagueMembership;
use App\Services\RefereeBooking;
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

        // Browse Teams: 12 per page, like Browse Leagues
        $otherTeams = $otherTeamsQuery->latest()
            ->paginate(12)
            ->withQueryString()
            ->fragment('browse-teams');

        // Tab 2: Friendly Matches (Results, Fixture Proposals, Upcoming Fixtures, Score Verifications)
        $results = collect();
        $incomingProposals = collect();
        $outgoingProposals = collect();
        $upcomingFixtures = collect();
        $incomingVerifications = collect();
        $outgoingVerifications = collect();

        if ($myTeam) {
            // Proposals whose date has passed can no longer be played.
            Fixture::declineExpiredProposals();

            $baseQuery = Fixture::with(['homeTeam', 'awayTeam'])
                ->whereNull('league_id')
                ->where(function ($q) use ($myTeam) {
                    $q->where('home_team_id', $myTeam->id)
                      ->orWhere('away_team_id', $myTeam->id);
                });

            // 1. Results (Verified completed matches) + goalscorers for the result pop-up
            $results = (clone $baseQuery)
                ->with('goals.player')
                ->where('status', 'completed')
                ->orderByDesc('match_date')
                ->get();

            // 2A. Fixture Proposals - Incoming (Opponent proposed a friendly, waiting for our answer)
            $incomingProposals = (clone $baseQuery)
                ->where('status', 'requested')
                ->awaitingAnswerFrom($myTeam->id)
                ->orderBy('match_date')
                ->get();

            // 2B. Fixture Proposals - Outgoing (We proposed a friendly, waiting for opponent)
            $outgoingProposals = (clone $baseQuery)
                ->where('status', 'requested')
                ->proposedBy($myTeam->id)
                ->orderBy('match_date')
                ->get();

            // 3. Upcoming Fixtures (Accepted matches awaiting play / score entry)
            //    Both squads are loaded for the Log Score pop-up (goalscorers).
            $approvedSquad = fn ($q) => $q->wherePivot('status', 'approved')->orderBy('full_name');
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

        Fixture::declineExpiredProposals();

        // Goals loaded so each match opens the result pop-up with its goalscorers.
        $pastMatches = Fixture::with(['homeTeam', 'awayTeam', 'goals.player', 'league'])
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

        if (! $opponent->open_for_friendlies) {
            return back()->with('error', $opponent->name . ' is not taking friendly matches right now.');
        }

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
            'submitted_by_team_id' => $myTeam->id,   // Proposer (waiting for the other team)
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
        abort_unless($myTeam && $this->isAnswerer($fixture, $myTeam), 403);

        if ($fixture->status !== 'requested') {
            return back()->with('error', 'This fixture proposal is no longer pending.');
        }

        if ($fixture->match_date->isPast()) {
            Fixture::declineExpiredProposals();
            return back()->with('error', 'The proposed match date has already passed, so the proposal was declined. Ask the other team for a new date.');
        }

        $fixture->update(['status' => 'scheduled', 'submitted_by_team_id' => null]);

        return back()->with('success', 'Fixture accepted! vs ' . $fixture->opponentOf($myTeam->id)->name . ' added to Upcoming Fixtures.');
    }

    /**
     * Receiving manager declines the proposal.
     */
    public function declineProposal(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && $this->isAnswerer($fixture, $myTeam), 403);

        if ($fixture->status !== 'requested') {
            return back()->with('error', 'This fixture proposal is no longer pending.');
        }

        // Kept as "declined" (not deleted) so the upcoming Notifications feature can inform the proposer.
        $fixture->update(['status' => 'declined']);

        return back()->with('success', 'Fixture proposal from ' . $fixture->opponentOf($myTeam->id)->name . ' declined.');
    }

    /**
     * Proposing manager withdraws a proposal that has not been answered yet.
     */
    public function cancelProposal(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless(
            $myTeam && is_null($fixture->league_id) && $fixture->involves($myTeam->id) && $fixture->proposerTeamId() === $myTeam->id,
            403
        );

        if ($fixture->status !== 'requested') {
            return back()->with('error', 'This fixture proposal is no longer pending.');
        }

        $opponentName = $fixture->opponentOf($myTeam->id)->name;
        $fixture->delete();

        return back()->with('success', 'Fixture proposal to ' . $opponentName . ' cancelled.');
    }

    /**
     * Either manager proposes a new date / venue for an accepted friendly.
     * The match goes back to Fixture Proposals until the other team accepts it.
     */
    public function rescheduleFriendly(Request $request, Fixture $fixture, RefereeBooking $booking): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && is_null($fixture->league_id) && $fixture->involves($myTeam->id), 403);

        if ($fixture->status !== 'scheduled') {
            return back()->with('error', 'Only upcoming matches can be rescheduled.');
        }

        $validated = $request->validate([
            'match_date' => ['required', 'date', 'after:now'],
            'venue' => ['nullable', 'string', 'max:150'],
        ], [
            'match_date.after' => 'Please pick a new match date and time in the future.',
        ]);

        $opponent = $fixture->opponentOf($myTeam->id);

        if ($this->pendingProposalBetween($myTeam->id, $opponent->id)) {
            return back()->with('error', 'There is already a pending fixture proposal between your team and ' . $opponent->name . '. Sort that one out first.');
        }

        $fixture->update([
            'match_date' => $validated['match_date'],
            'venue' => ($validated['venue'] ?? null) ?: $fixture->venue,
            'status' => 'requested',
            'submitted_by_team_id' => $myTeam->id,
        ]);

        // The referee agreed to the old date: release them (and any waiting request).
        $released = $booking->releaseFixture($fixture, 'The friendly was moved to a new date.');

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'New date sent to ' . $opponent->name . '. The match is back in Fixture Proposals until they accept it.'
                . ($released ? ' Its referee booking was released: request a referee again once the new date is accepted.' : ''));
    }

    /**
     * Either manager calls off an accepted friendly that has no score yet.
     */
    public function cancelFriendly(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam && is_null($fixture->league_id) && $fixture->involves($myTeam->id), 403);

        if ($fixture->status !== 'scheduled') {
            return back()->with('error', 'Only upcoming matches without a score can be cancelled.');
        }

        $opponentName = $fixture->opponentOf($myTeam->id)->name;
        $fixture->delete();

        // TODO: Notify the opponent's manager once Notifications are built.

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'Friendly against ' . $opponentName . ' cancelled.');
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

    /**
     * The team that has to answer a pending friendly proposal (not the one that sent it).
     */
    private function isAnswerer(Fixture $fixture, Team $team): bool
    {
        return is_null($fixture->league_id)
            && $fixture->involves($team->id)
            && $fixture->proposerTeamId() !== $team->id;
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