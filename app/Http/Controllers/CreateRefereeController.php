<?php

namespace App\Http\Controllers;

use App\Http\Requests\RefereeProfileRequest;
use App\Models\RefereeProfile;
use App\Services\RefereeProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * "Become a Referee": one referee profile per user.
 */
class CreateRefereeController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->refereeProfile()->exists()) {
            return redirect()->route('referees.index', ['tab' => 'profile']);
        }

        $team = $user->managedTeams()->first();

        return view('referees.create-referee', [
            'defaults' => [
                'whatsapp_number' => $user->whatsapp_number ?: $team?->whatsapp_number,
                'coverage_state' => $user->state ?: $team?->state,
                'coverage_district' => $user->district ?: $team?->district,
                'telegram_handle' => $team?->telegram_handle,
            ],
        ]);
    }

    public function store(RefereeProfileRequest $request, RefereeProfileService $profiles): RedirectResponse
    {
        $user = Auth::user();

        if ($user->refereeProfile()->exists()) {
            return redirect()->route('referees.index', ['tab' => 'profile'])
                ->with('error', 'You already have a referee profile.');
        }

        $profile = $profiles->save($user, new RefereeProfile(['is_available' => true]), $request->validated(), $request->file('certificate'));

        $message = match (true) {
            $profile->isPending() => 'You are now in the Referee Directory! Your certificate is waiting for admin approval. The Verified badge appears once it is approved.',
            $profile->isCertified() => 'You are now in the Referee Directory! Upload your certificate any time to get the Verified badge.',
            default => 'You are now in the Referee Directory as an uncertified referee. Managers see you when they include uncertified referees.',
        };

        return redirect()->route('referees.index', ['tab' => 'profile'])->with('success', $message);
    }
}
