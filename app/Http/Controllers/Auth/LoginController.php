<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            // Vérification si le compte est actif
            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Votre compte a été désactivé. Veuillez contacter l\'administrateur.',
                ])->onlyInput('email');
            }

            // Redirection selon le rôle métier
            return $this->redirectBasedOnRole($user);
        }

        return back()->withErrors([
            'email' => 'Les identifiants fournis ne correspondent pas à nos enregistrements.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Logique de redirection centralisée basée sur les rôles DB
     */
    private function redirectBasedOnRole($user): RedirectResponse
    {
        if ($user->hasRole('Super Admin')) {
            return redirect()->intended(route('dashboard.admin'));
        }
        
        if ($user->hasRole('Réceptionniste')) {
            return redirect()->intended(route('dashboard.reception'));
        }

        if ($user->hasRole('Comptable')) {
            return redirect()->intended(route('dashboard.accounting'));
        }

        if ($user->hasRole('Manager')) {
            return redirect()->intended(route('dashboard.manager'));
        }

        // Dashboard générique par défaut
        return redirect()->intended(route('dashboard'));
    }
}