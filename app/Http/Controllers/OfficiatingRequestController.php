<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\OfficiatingRequest;
use App\Models\User;
use App\Services\RefereeBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Hiring workflow: manager / league admin sends a request for a fixture,
 * the referee accepts or declines, either side can back out before kick-off.
 */
class OfficiatingRequestController extends Controller
{
    public function store(Request $request, RefereeBooking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'fixture_id' => ['required', 'integer', 'exists:fixtures,id'],
            'referee_id' => ['required', 'integer', 'exists:referee_profiles,user_id'],
            'message' => ['nullable', 'string', 'max:500'],
            'requester_whatsapp' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s\-]{7,19}$/'],
        ], [
            'fixture_id.required' => 'Choose the match you need a referee for.',
            'requester_whatsapp.required' => 'Add your WhatsApp number so the referee can contact you after accepting.',
            'requester_whatsapp.regex' => 'Enter a valid phone number, e.g. 012-345 6789.',
        ]);

        $user = Auth::user();
        $fixture = Fixture::with(['league', 'homeTeam', 'awayTeam'])->findOrFail($validated['fixture_id']);
        abort_unless($booking->canManage($user, $fixture), 403);

        $referee = User::findOrFail($validated['referee_id']);

        $booking->send($user, $fixture, $referee, $validated['message'] ?? null, trim($validated['requester_whatsapp']));

        return back()->with('success', 'Request sent to ' . $referee->name . ' for ' . $fixture->homeTeam->name . ' vs ' . $fixture->awayTeam->name
            . '. Their contact details appear under Sent Requests once they accept.');
    }

    public function accept(OfficiatingRequest $officiatingRequest, RefereeBooking $booking): RedirectResponse
    {
        $this->authorizeReferee($officiatingRequest);
        $booking->accept($officiatingRequest);

        return redirect()->route('referees.index', ['tab' => 'profile'])
            ->with('success', 'Match accepted! It is in your Upcoming Matches with the organiser\'s WhatsApp contact.');
    }

    public function decline(OfficiatingRequest $officiatingRequest, RefereeBooking $booking): RedirectResponse
    {
        $this->authorizeReferee($officiatingRequest);
        $booking->decline($officiatingRequest);

        return back()->with('success', 'Request declined.');
    }

    public function withdraw(OfficiatingRequest $officiatingRequest, RefereeBooking $booking): RedirectResponse
    {
        $this->authorizeReferee($officiatingRequest);
        $booking->withdraw($officiatingRequest);

        return back()->with('success', 'You withdrew from the match. The organiser can now request another referee.');
    }

    /**
     * Requester cancels a pending request, or removes the accepted referee.
     */
    public function cancel(OfficiatingRequest $officiatingRequest, RefereeBooking $booking): RedirectResponse
    {
        abort_unless((int) $officiatingRequest->requested_by === Auth::id(), 403);

        $wasAccepted = $officiatingRequest->isAccepted();
        $booking->cancel($officiatingRequest);

        return back()->with('success', $wasAccepted
            ? 'Referee removed from the match. You can request another referee.'
            : 'Request cancelled.');
    }

    private function authorizeReferee(OfficiatingRequest $officiatingRequest): void
    {
        abort_unless((int) $officiatingRequest->referee_id === Auth::id(), 403);
    }
}
