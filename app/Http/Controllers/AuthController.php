<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRouteName());
        }

        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $remember = (bool) ($credentials['remember'] ?? false);

        $attempted = Auth::attempt(
            ['login' => $credentials['login'], 'password' => $credentials['password']],
            $remember
        );

        if (! $attempted) {
            $attempted = Auth::attempt(
                ['email' => $credentials['login'], 'password' => $credentials['password']],
                $remember
            );
        }

        if (! $attempted) {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Identifiants incorrects.']);
        }

        $request->session()->regenerate();

        $user = $request->user();
        $home = route($user?->homeRouteName() ?? 'dashboard');

        if ($user && ! $user->isAdmin()) {
            return redirect()->to($home);
        }

        return redirect()->intended($home);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
