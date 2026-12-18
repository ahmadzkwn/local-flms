<?php

namespace App\Http\Controllers;

use App\Models\League;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CreateLeagueController extends Controller
{
    public function create(): View
    {
        return view('leagues.create-league');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(self::rules(), self::messages());

        $league = League::create([
            'admin_id' => Auth::id(),
            'name' => $validated['name'],
            'logo' => $request->hasFile('logo') ? $request->file('logo')->store('league-logos', 'public') : null,
            'format' => $validated['format'],
            'max_teams' => $validated['max_teams'],
            'venue' => $validated['venue'],
            'district' => $validated['district'],
            'state' => $validated['state'],
            'registration_fee' => $validated['registration_fee'] ?? 0,
            'registration_rules' => $validated['registration_rules'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'is_public' => $request->boolean('is_public'),
            'points_win' => $validated['points_win'] ?? 3,
            'points_draw' => $validated['points_draw'] ?? 1,
            'points_loss' => $validated['points_loss'] ?? 0,
            'status' => League::STATUS_OPEN,
        ]);

        return redirect()->route('leagues.manage', $league)
            ->with('success', 'League created! Share the join code ' . $league->join_code . ' with teams you want to invite.');
    }

    /**
     * Shared with MyLeagueController@update.
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'format' => ['required', 'in:' . League::FORMAT_ROUND_ROBIN . ',' . League::FORMAT_KNOCKOUT],
            'max_teams' => ['required', 'integer', 'min:' . League::MIN_TEAMS, 'max:' . League::MAX_TEAMS],
            'venue' => ['required', 'string', 'max:150'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'registration_fee' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'registration_rules' => ['nullable', 'string', 'max:3000'],
            'start_date' => ['nullable', 'date'],
            'is_public' => ['nullable', 'boolean'],
            'points_win' => ['nullable', 'integer', 'min:0', 'max:10'],
            'points_draw' => ['nullable', 'integer', 'min:0', 'max:10', 'lte:points_win'],
            'points_loss' => ['nullable', 'integer', 'min:0', 'max:10', 'lte:points_draw'],
        ];
    }

    public static function messages(): array
    {
        return [
            'max_teams.min' => 'A league needs at least 2 team slots.',
            'max_teams.max' => 'A league can have at most 32 teams.',
            'points_draw.lte' => 'Points for a draw cannot be more than points for a win.',
            'points_loss.lte' => 'Points for a loss cannot be more than points for a draw.',
        ];
    }
}
