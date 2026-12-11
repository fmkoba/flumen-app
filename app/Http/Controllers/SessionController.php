<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ], [
            'email.*' => 'Informe um e-mail válido.',
            'password.*' => 'Informe sua senha.',
        ]);

        $email = Str::lower($credentials['email']);
        $password = $credentials['password'];

        if (strlen($password) > 72 || str_contains($password, "\0") || ! Auth::attempt([
            fn (Builder $query) => $query->whereRaw('LOWER(email) = ?', [$email])->whereNull('suspended_at'),
            'password' => $password,
        ])) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }
}
