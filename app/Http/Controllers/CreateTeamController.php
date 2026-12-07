<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CreateTeamController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::user()->managedTeams()->exists()) {
            return redirect()->route('teams.index')
                ->with('error', 'You already own a team. Delete your current team first if you want to create a new one.');
        }

        return view('teams.create-team');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->managedTeams()->exists()) {
            return redirect()->route('teams.index')
                ->with('error', 'You can only own one team at a time.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:teams,name'],
            'crest' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'skill_tier' => ['required', 'in:Casual,Intermediate,Competitive'],
            'kit_colors' => ['nullable', 'string', 'max:100'],
            'whatsapp_number' => ['nullable', 'required_without:telegram_handle', 'string', 'max:25'],
            'telegram_handle' => ['nullable', 'required_without:whatsapp_number', 'string', 'max:60'],
            'instagram_handle' => ['nullable', 'string', 'max:60'],
            'preferred_days' => ['nullable', 'string', 'max:100'],
            'open_for_friendlies' => ['nullable', 'boolean'],
        ], [
            'whatsapp_number.required_without' => 'Please provide at least a WhatsApp number or a Telegram username.',
            'telegram_handle.required_without' => 'Please provide at least a Telegram username or a WhatsApp number.',
        ]);

        $crestPath = $request->hasFile('crest')
            ? $request->file('crest')->store('crests', 'public')
            : null;

        $team = Team::create([
            'manager_id' => $user->id,
            'name' => $validated['name'],
            'crest' => $crestPath,
            'district' => $validated['district'],
            'state' => $validated['state'],
            'skill_tier' => $validated['skill_tier'],
            'kit_colors' => $validated['kit_colors'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'telegram_handle' => $validated['telegram_handle'] ?? null,
            'instagram_handle' => $validated['instagram_handle'] ?? null,
            'preferred_days' => $validated['preferred_days'] ?? null,
            'open_for_friendlies' => $request->boolean('open_for_friendlies', true),
        ]);

        if ($user->player) {
            $team->players()->attach($user->player->id, [
                'role' => 'captain',
                'position' => $user->player->preferred_position,
                'status' => 'approved',
            ]);
        }

        return redirect()->route('teams.index')
            ->with('success', 'Team "' . $team->name . '" created successfully!');
    }
}