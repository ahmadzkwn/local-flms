<?php

namespace App\Http\Controllers;

use App\Models\RefereeProfile;
use App\Services\RefereeProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin: approve or reject referee certificates ("Verified Official" badge).
 * Routes are behind the "admin" middleware.
 */
class RefereeVerificationController extends Controller
{
    private const TABS = [RefereeProfile::STATUS_PENDING, RefereeProfile::STATUS_VERIFIED, RefereeProfile::STATUS_REJECTED];

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), self::TABS, true) ? $request->query('status') : RefereeProfile::STATUS_PENDING;

        $profiles = RefereeProfile::with(['user', 'verifier'])
            ->where('verification_status', $status)
            // Oldest first for the queue, latest decision first for the others.
            ->when($status === RefereeProfile::STATUS_PENDING, fn ($q) => $q->oldest('updated_at'), fn ($q) => $q->latest('verified_at'))
            ->paginate(20)
            ->withQueryString();

        $counts = RefereeProfile::whereIn('verification_status', self::TABS)
            ->selectRaw('verification_status, count(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        return view('referees.admin.verifications', compact('status', 'profiles', 'counts'));
    }

    public function approve(RefereeProfile $referee, RefereeProfileService $profiles): RedirectResponse
    {
        $this->assertReviewable($referee);

        if ($referee->isVerified()) {
            return back()->with('error', 'This referee is already verified.');
        }

        $profiles->approve($referee, Auth::user());

        return back()->with('success', $referee->user->name . ' is now a Verified Official.');
    }

    public function reject(Request $request, RefereeProfile $referee, RefereeProfileService $profiles): RedirectResponse
    {
        $this->assertReviewable($referee);

        if (! $referee->isPending()) {
            return back()->with('error', 'Only certificates waiting for approval can be rejected. Use Revoke for a verified referee.');
        }

        $profiles->reject($referee, Auth::user(), $this->reason($request));

        return back()->with('success', 'Certificate of ' . $referee->user->name . ' rejected. They can see the reason and upload a new one.');
    }

    public function revoke(Request $request, RefereeProfile $referee, RefereeProfileService $profiles): RedirectResponse
    {
        $this->assertReviewable($referee);

        if (! $referee->isVerified()) {
            return back()->with('error', 'This referee is not verified.');
        }

        $profiles->reject($referee, Auth::user(), $this->reason($request));

        return back()->with('success', 'Verified badge removed from ' . $referee->user->name . '.');
    }

    private function reason(Request $request): string
    {
        return trim($request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Give the referee a reason so they know what to fix.',
        ])['reason']);
    }

    private function assertReviewable(RefereeProfile $referee): void
    {
        // An admin cannot approve their own certificate.
        abort_if((int) $referee->user_id === Auth::id(), 403, 'You cannot review your own certificate.');

        abort_unless($referee->isCertified() && $referee->certificate_path, 422, 'This referee has no certificate to review.');
    }
}
