<?php

namespace App\Http\Controllers;

use App\Http\Requests\RefereeProfileRequest;
use App\Models\RefereeProfile;
use App\Services\RefereeBooking;
use App\Services\RefereeProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * My Referee Profile: edit, accepting-requests switch, leave the directory, certificate file.
 */
class MyRefereeController extends Controller
{
    public function update(RefereeProfileRequest $request, RefereeProfileService $profiles): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->refereeProfile;

        if (! $profile) {
            return redirect()->route('referees.create');
        }

        $wasPending = $profile->isPending();
        $profiles->save($user, $profile, $request->validated(), $request->file('certificate'));

        $message = $profile->isPending() && ! $wasPending
            ? 'Profile saved. Your certificate is waiting for admin approval.'
            : 'Referee profile saved.';

        return redirect()->route('referees.index', ['tab' => 'profile'])->with('success', $message);
    }

    public function toggleAvailability(): RedirectResponse
    {
        $profile = Auth::user()->refereeProfile;
        abort_unless($profile, 404);

        $profile->update(['is_available' => ! $profile->is_available]);

        return back()->with('success', $profile->is_available
            ? 'You are accepting requests again and are listed in the directory.'
            : 'You are hidden from the directory and will not get new requests. Matches you accepted are not affected.');
    }

    public function destroy(RefereeBooking $booking, RefereeProfileService $profiles): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->refereeProfile;
        abort_unless($profile, 404);

        $upcoming = $booking->upcomingBookingCount($user);
        if ($upcoming > 0) {
            return back()->with('error', 'You have ' . $upcoming . ' upcoming ' . ($upcoming === 1 ? 'match' : 'matches') . ' you accepted. Withdraw from ' . ($upcoming === 1 ? 'it' : 'them') . ' before leaving the directory.');
        }

        $booking->declineAllPending($user, 'The referee left the directory.');
        $profiles->delete($profile);

        return redirect()->route('referees.index', ['tab' => 'profile'])
            ->with('success', 'Your referee profile was deleted. You can register again any time.');
    }

    /**
     * Private certificate file: only its owner and admins may open it.
     */
    public function certificate(RefereeProfile $referee): StreamedResponse
    {
        $user = Auth::user();
        abort_unless((int) $referee->user_id === $user->id || $user->isAdmin(), 403);

        $disk = Storage::disk(RefereeProfileService::DISK);
        abort_unless($referee->certificate_path && $disk->exists($referee->certificate_path), 404);

        $extension = pathinfo($referee->certificate_path, PATHINFO_EXTENSION);

        return $disk->response($referee->certificate_path, 'certificate-' . $referee->id . '.' . $extension, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
