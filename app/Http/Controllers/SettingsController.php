<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Settings: how you sign in (email, password), what others can see (privacy),
 * and account actions (log out, delete account).
 */
class SettingsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('settings.index', [
            'user' => $user,
            'blockers' => $this->deleteBlockers(),
        ]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validateWithBag('email', [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => 'That password is not right.',
        ]);

        $user->update(['email' => strtolower($validated['email'])]);

        return redirect()->route('settings.index')->with('success', 'Email address updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'That password is not right.',
            'password.different' => 'Choose a password you are not using now.',
        ]);

        $user = Auth::user();
        $user->update(['password' => $validated['password']]);

        // Sign out other devices that still use the old password
        Auth::logoutOtherDevices($validated['password']);

        return redirect()->route('settings.index')->with('success', 'Password updated.');
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $showWhatsapp = $request->boolean('whatsapp_visible');

        if ($showWhatsapp && blank($user->whatsapp_number)) {
            throw ValidationException::withMessages([
                'whatsapp_visible' => 'Add your WhatsApp number in Edit profile first.',
            ])->errorBag('privacy');
        }

        $user->update([
            'whatsapp_visible' => $showWhatsapp,
            'show_location' => $request->boolean('show_location'),
            'discoverable' => $request->boolean('discoverable'),
        ]);

        return redirect()->route('settings.index')->with('success', 'Privacy settings saved.');
    }

    /**
     * Delete the account. Not allowed while the user manages a team or runs a
     * league, because deleting the user would delete those too.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('delete', [
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'That password is not right.',
        ]);

        if ($this->deleteBlockers()->isNotEmpty()) {
            return redirect()->route('settings.index')
                ->with('error', 'Hand over or delete your team and leagues before deleting your account.');
        }

        $user = Auth::user();
        $files = array_filter([$user->avatar, $user->cover_photo]);
        $certificate = $user->refereeProfile?->certificate_path;

        // Log out first: logging out saves the user's "remember me" token, which
        // would otherwise write the deleted row back.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($user) {
            // Keep the player card (and its goals) on record, just unlinked.
            $user->player()->update(['user_id' => null]);
            $user->delete();
        });

        Storage::disk('public')->delete($files);
        if ($certificate) {
            Storage::disk('local')->delete($certificate);
        }

        return redirect()->route('login.form')->with('success', 'Your account has been deleted.');
    }

    /** Teams and leagues that would be deleted with this user. */
    private function deleteBlockers()
    {
        $user = Auth::user();

        return $user->managedTeams()->get(['id', 'name'])->map(fn ($team) => ['type' => 'team', 'name' => $team->name])
            ->concat($user->administeredLeagues()->get(['id', 'name'])->map(fn ($league) => ['type' => 'league', 'name' => $league->name]))
            ->values();
    }
}
