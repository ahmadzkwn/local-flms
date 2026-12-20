<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\FixtureGoal;
use App\Models\Player;
use App\Models\RefereeProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * User profiles (LinkedIn-style): view any member, edit your own, and create or
 * claim your Player card (needed to join a squad).
 */
class ProfileController extends Controller
{
    public const POSITIONS = ['GK' => 'Goalkeeper', 'DEF' => 'Defender', 'MID' => 'Midfielder', 'FWD' => 'Forward'];

    public function me(): RedirectResponse
    {
        return redirect(Auth::user()->profileUrl());
    }

    public function show(User $user): View
    {
        $viewer = Auth::user();
        $isOwner = $viewer->id === $user->id;

        $player = $user->player;
        $playerTeams = $player
            ? $player->teams()->wherePivot('status', 'approved')->orderBy('name')->get()
            : collect();
        $managedTeam = $user->managedTeams()->first();
        $leagues = $user->administeredLeagues()->whereIn('status', ['open', 'ongoing'])->latest()->get();
        $referee = $user->refereeProfile;
        $primaryTeam = $managedTeam ?? $playerTeams->first();

        $teamIds = $playerTeams->pluck('id')->push($managedTeam?->id)->filter()->unique()->values();

        // Verified matches of the user's teams, newest first (Activity > Matches)
        $matchQuery = Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', Fixture::STATUS_COMPLETED)
            ->where(fn ($q) => $q->whereIn('home_team_id', $teamIds)->orWhereIn('away_team_id', $teamIds));
        $matchCount = $teamIds->isEmpty() ? 0 : (clone $matchQuery)->count();
        $matches = $teamIds->isEmpty() ? collect() : $matchQuery->orderByDesc('match_date')->take(6)->get();

        // Goals per match for this player (Activity > Goals, and "You scored" lines)
        $goalRows = $player
            ? FixtureGoal::with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league'])
                ->where('player_id', $player->id)
                ->where('is_own_goal', false)
                ->whereHas('fixture', fn ($q) => $q->where('status', Fixture::STATUS_COMPLETED))
                ->get()
            : collect();
        $goalsByFixture = $goalRows->groupBy('fixture_id')->map(fn ($rows) => (int) $rows->sum('goals'));
        $goalMatches = $goalRows->unique('fixture_id')->pluck('fixture')->sortByDesc('match_date')->take(6)->values();

        return view('profiles.show', [
            'user' => $user,
            'isOwner' => $isOwner,
            'player' => $player,
            'playerTeams' => $playerTeams,
            'managedTeam' => $managedTeam,
            'primaryTeam' => $primaryTeam,
            'leagues' => $leagues,
            'referee' => $referee && $referee->is_available ? $referee : ($isOwner ? $referee : null),
            'headline' => $this->headline($player, $managedTeam, $playerTeams->first(), $referee),
            'showLocation' => $isOwner || $user->show_location,
            'whatsappLink' => $user->whatsappLinkFor($viewer),
            'stats' => [
                'matches' => $matchCount,
                'goals' => (int) $goalRows->sum('goals'),
                'teams' => $teamIds->count(),
            ],
            'matches' => $matches,
            'goalMatches' => $goalMatches,
            'goalsByFixture' => $goalsByFixture,
            'teamIds' => $teamIds,
            'teammates' => $this->teammates($primaryTeam, $player),
            'nearby' => ($isOwner || $user->show_location) ? $this->playersNear($user) : collect(),
            'positions' => self::POSITIONS,
            'states' => RefereeProfile::STATES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:200'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(RefereeProfile::STATES)],
            'whatsapp_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'instagram_handle' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'position' => ['nullable', Rule::in(array_keys(self::POSITIONS))],
            'dominant_foot' => ['nullable', 'in:Right,Left,Both'],
            'age' => ['nullable', 'integer', 'min:10', 'max:70'],
        ], [
            'whatsapp_number.regex' => 'Use digits only, e.g. 012-345 6789.',
            'instagram_handle.regex' => 'Instagram usernames use letters, numbers, dots and underscores.',
        ]);

        $showWhatsapp = $request->boolean('whatsapp_visible');
        if ($showWhatsapp && blank($validated['whatsapp_number'] ?? null)) {
            throw ValidationException::withMessages(['whatsapp_number' => 'Add your WhatsApp number to show the WhatsApp button.']);
        }

        $user->fill([
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'bio' => $validated['bio'] ?? null,
            'district' => $validated['district'] ?? null,
            'state' => $validated['state'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'whatsapp_visible' => $showWhatsapp,
            'instagram_handle' => isset($validated['instagram_handle']) ? ltrim($validated['instagram_handle'], '@') : null,
        ]);

        $user->avatar = $this->replaceUpload($request, 'avatar', 'avatars', $user->avatar, $request->boolean('remove_avatar'));
        $user->cover_photo = $this->replaceUpload($request, 'cover_photo', 'covers', $user->cover_photo, $request->boolean('remove_cover'));
        $user->save();

        if ($user->player) {
            $user->player->update([
                'preferred_position' => $validated['position'] ?? null,
                'dominant_foot' => $validated['dominant_foot'] ?? null,
                'age' => $validated['age'] ?? null,
            ]);
        }

        return redirect($user->profileUrl())->with('success', 'Profile updated.');
    }

    /**
     * Create a Player card for yourself (needed to request to join a squad).
     */
    public function createPlayerCard(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (Player::where('user_id', $user->id)->exists()) {
            return redirect($user->profileUrl())->with('error', 'You already have a player card.');
        }

        $validated = $request->validate([
            'position' => ['nullable', Rule::in(array_keys(self::POSITIONS))],
            'dominant_foot' => ['nullable', 'in:Right,Left,Both'],
            'age' => ['nullable', 'integer', 'min:10', 'max:70'],
        ]);

        Player::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'preferred_position' => $validated['position'] ?? null,
            'dominant_foot' => $validated['dominant_foot'] ?? null,
            'age' => $validated['age'] ?? null,
        ]);

        return redirect($user->profileUrl())->with('success', 'Player card created. You can now request to join a squad.');
    }

    /**
     * Claim the card a team manager made for you, using its link code (e.g. PL-7K2QX).
     * Rate limited (see AppServiceProvider "player-code").
     */
    public function linkPlayerCard(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (Player::where('user_id', $user->id)->exists()) {
            return redirect($user->profileUrl())->with('error', 'You already have a player card.');
        }

        $request->validate(['link_code' => ['required', 'string', 'max:20']], [
            'link_code.required' => 'Enter the link code your team manager gave you.',
        ]);

        $code = strtoupper(trim($request->input('link_code')));
        if (! str_starts_with($code, 'PL-')) {
            $code = 'PL-' . $code;
        }

        $linked = DB::transaction(function () use ($code, $user) {
            $player = Player::where('link_code', $code)->whereNull('user_id')->lockForUpdate()->first();
            $player?->update(['user_id' => $user->id]);

            return $player;
        });

        if (! $linked) {
            return redirect($user->profileUrl())->with('error', 'That code does not match an unclaimed player card. Check it with your team manager.');
        }

        $teams = $linked->teams()->wherePivot('status', 'approved')->pluck('name');

        return redirect($user->profileUrl())->with('success', 'Player card linked' . ($teams->isNotEmpty() ? ': you are now in the ' . $teams->join(', ') . ' squad.' : '.'));
    }

    /**
     * Save a new upload (deleting the old file), remove it, or keep it.
     */
    private function replaceUpload(Request $request, string $field, string $folder, ?string $current, bool $remove): ?string
    {
        if ($request->hasFile($field)) {
            if ($current) {
                Storage::disk('public')->delete($current);
            }

            return $request->file($field)->store($folder, 'public');
        }

        if ($remove && $current) {
            Storage::disk('public')->delete($current);

            return null;
        }

        return $current;
    }

    private function headline(?Player $player, $managedTeam, $playerTeam, ?RefereeProfile $referee): string
    {
        $position = self::POSITIONS[$player?->preferred_position] ?? null;
        $parts = [];

        if ($managedTeam) {
            $parts[] = ($position ? $position . ' · ' : '') . 'Manager of ' . $managedTeam->name;
        } elseif ($playerTeam) {
            $parts[] = ($position ?? 'Player') . ' at ' . $playerTeam->name;
        } elseif ($position) {
            $parts[] = $position;
        }

        if ($referee && $referee->is_available) {
            $parts[] = 'Referee';
        }

        return $parts ? implode(' · ', $parts) : 'XI member';
    }

    /** Up to 5 squad-mates from the user's main team (linked players open their profile). */
    private function teammates($team, ?Player $player): Collection
    {
        if (! $team) {
            return collect();
        }

        return $team->players()
            ->with('user')
            ->wherePivot('status', 'approved')
            ->when($player, fn ($q) => $q->where('players.id', '!=', $player->id))
            ->orderBy('full_name')
            ->take(5)
            ->get();
    }

    /**
     * Members with a player card in the same state who agreed to be suggested and show
     * their location; the same district comes first.
     */
    private function playersNear(User $user): Collection
    {
        if (! $user->state) {
            return collect();
        }

        return User::with(['player.teams' => fn ($q) => $q->wherePivot('status', 'approved')])
            ->where('id', '!=', $user->id)
            ->where('id', '!=', Auth::id())
            ->where('discoverable', true)
            ->where('show_location', true)
            ->where('state', $user->state)
            ->whereHas('player')
            ->orderByRaw('case when district = ? then 0 else 1 end', [(string) $user->district])
            ->orderBy('name')
            ->take(4)
            ->get();
    }
}
