<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $account = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [
                'bail', 'required', 'string', 'min:12', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('A senha deve ter até 72 bytes e não pode conter caracteres nulos.');
                    }
                },
            ],
        ], [
            'name.*' => 'Informe um nome com até 255 caracteres.',
            'email.*' => 'Informe um e-mail válido.',
            'password.required' => 'Escolha uma senha.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'Use pelo menos 12 caracteres na senha.',
            'password.confirmed' => 'As senhas precisam ser iguais.',
        ]);

        $account['email'] = Str::lower($account['email']);

        if (User::query()->whereRaw('LOWER(email) = ?', [$account['email']])->exists()) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este e-mail.']);
        }

        try {
            $user = User::create($account);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este e-mail.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }
}
