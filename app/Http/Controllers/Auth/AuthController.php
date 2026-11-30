<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'club' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Fyll i ditt namn.',
            'email.required' => 'Fyll i din e-postadress.',
            'email.email' => 'E-postadressen ser inte rätt ut.',
            'email.unique' => 'Det finns redan ett konto med den e-postadressen.',
            'password.required' => 'Välj ett lösenord.',
            'password.min' => 'Lösenordet måste vara minst 8 tecken.',
            'password.confirmed' => 'Lösenorden stämmer inte överens.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'club' => $data['club'] ?? null,
            'password' => $data['password'],
        ]);

        // Bekräftelsemejl. Ett mejlfel får inte stoppa registreringen.
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        // Ingen e-postformatkontroll vid inloggning (testkontot loggar in med "test")
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Fyll i din e-postadress.',
            'password.required' => 'Fyll i ditt lösenord.',
        ]);

        $credentials['email'] = Str::lower($credentials['email']);
        $key = $credentials['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()
                ->withErrors(['email' => "För många försök. Vänta $minutes min och försök igen."])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);

            return back()
                ->withErrors(['email' => 'Fel e-postadress eller lösenord.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
