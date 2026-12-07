<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        if ($request->filled('skill_tier')) {
            $otherTeamsQuery->where('skill_tier', $request->skill_tier);
        }

        $otherTeams = $otherTeamsQuery->latest()->get();

        // All opponents list for scheduling an agreed friendly match
        $opponentsList = $myTeam
            ? Team::where('id', '!=', $myTeam->id)->orderBy('name')->get()
            : collect();

        // Tab 2: Friendly Matches (Results, Upcoming Fixtures, Incoming & Outgoing Verifications)
        $results = collect();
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

            // 2. Upcoming Fixtures (Scheduled matches awaiting play / score entry)
            $upcomingFixtures = (clone $baseQuery)
                ->where('status', 'scheduled')
                ->orderBy('match_date')
                ->get();

            // 3A. Score Verification - Incoming (Opponent logged score, waiting for us)
            $incomingVerifications = (clone $baseQuery)
                ->where('status', 'pending_confirmation')
                ->where('submitted_by_team_id', '!=', $myTeam->id)
                ->orderByDesc('updated_at')
                ->get();

            // 3B. Score Verification - Outgoing (We logged score, waiting for opponent)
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
            'opponentsList',
            'results',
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
            'skill_tier' => ['required', 'in:Casual,Intermediate,Competitive'],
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
            'skill_tier' => $validated['skill_tier'],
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
    public function destroy(Team $team): RedirectResponse
    {
        abort_unless($team->manager_id === Auth::id(), 403);

        if ($team->crest) {
            Storage::disk('public')->delete($team->crest);
        }

        $teamName = $team->name;
        $team->delete();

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

        return view('teams.other-team', compact(
            'team',
            'myTeam',
            'approvedPlayers',
            'pastMatches',
            'alreadyMemberOrPending'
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
     * Schedule a friendly match directly (after coordinating via WhatsApp/Telegram).
     */
    public function scheduleFriendly(Request $request): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless($myTeam, 403);

        $validated = $request->validate([
            'opponent_team_id' => ['required', 'exists:teams,id', 'different:' . $myTeam->id],
            'match_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:150'],
        ]);

        Fixture::create([
            'league_id' => null,
            'home_team_id' => $myTeam->id,
            'away_team_id' => $validated['opponent_team_id'],
            'match_date' => $validated['match_date'],
            'venue' => $validated['venue'] ?: ($myTeam->district . ', ' . $myTeam->state),
            'status' => 'scheduled',
        ]);

        return redirect()->route('teams.index', ['tab' => 'friendlies'])
            ->with('success', 'Friendly fixture added to Upcoming Fixtures!');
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
    public function confirmScore(Fixture $fixture): RedirectResponse
    {
        $myTeam = Auth::user()->managedTeams()->first();
        abort_unless(
            $myTeam
            && ($fixture->home_team_id === $myTeam->id || $fixture->away_team_id === $myTeam->id)
            && $fixture->submitted_by_team_id !== $myTeam->id
            && $fixture->status === 'pending_confirmation',
            403
        );

        DB::transaction(function () use ($fixture) {
            $fixture->update(['status' => 'completed']);

            $home = $fixture->homeTeam;
            $away = $fixture->awayTeam;

            if ($fixture->home_score > $fixture->away_score) {
                $home->increment('wins');
                $away->increment('losses');
            } elseif ($fixture->home_score < $fixture->away_score) {
                $away->increment('wins');
                $home->increment('losses');
            } else {
                $home->increment('draws');
                $away->increment('draws');
            }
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