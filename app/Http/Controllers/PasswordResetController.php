<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Forgot password?" flow using Laravel's password broker:
 * 1. user enters their email, 2. we email a one-time link (valid 60 minutes),
 * 3. the link opens a form to choose a new password.
 *
 * With MAIL_MAILER=log (the default) the email is written to storage/logs/laravel.log
 * instead of being sent. Set real SMTP details in .env to send it.
 */
class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()
                ->withErrors(['email' => 'A reset link was sent recently. Please wait a minute before asking again.']);
        }

        // Same answer whether or not the email exists, so the form can't be used
        // to find out who has an account.
        return back()->with('status', 'If an account uses that email, a password reset link is on its way. Check your inbox.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60), // logs out "remember me" sessions
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login.get')
                ->with('status', 'Your password has been reset. You can log in with your new password.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'This reset link is invalid or has expired. Please ask for a new one.']);
    }
}
