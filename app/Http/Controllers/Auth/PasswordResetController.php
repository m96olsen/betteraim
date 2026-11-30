<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Fyll i din e-postadress.',
            'email.email' => 'E-postadressen ser inte rätt ut.',
        ]);

        try {
            $status = Password::sendResetLink(['email' => Str::lower($request->input('email'))]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withErrors(['email' => 'Mejlet kunde inte skickas just nu. Försök igen senare.'])
                ->onlyInput('email');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withErrors(['email' => 'Vänta en stund innan du ber om en ny länk.'])
                ->onlyInput('email');
        }

        // Samma svar oavsett om kontot finns, så att ingen kan ta reda på vilka adresser som är registrerade
        return back()->with('status', 'Om det finns ett konto med den adressen har vi skickat en länk för att välja nytt lösenord.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Fyll i din e-postadress.',
            'password.required' => 'Välj ett lösenord.',
            'password.min' => 'Lösenordet måste vara minst 8 tecken.',
            'password.confirmed' => 'Lösenorden stämmer inte överens.',
        ]);

        $status = Password::reset(
            [
                'email' => Str::lower($request->input('email')),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Lösenordet är bytt. Logga in med ditt nya lösenord.');
        }

        return back()
            ->withErrors(['email' => 'Länken är ogiltig eller har gått ut. Be om en ny länk.'])
            ->onlyInput('email');
    }
}
