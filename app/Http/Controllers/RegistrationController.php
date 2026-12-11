<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegistrationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $account = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['bail', 'required', 'string', 'min:12', 'confirmed', 'regex:/\A[^\x00]{1,72}\z/'],
        ], [
            'name.*' => 'Informe um nome com até 255 caracteres.',
            'email.*' => 'Informe um e-mail válido.',
            'password.required' => 'Escolha uma senha.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'Use pelo menos 12 caracteres na senha.',
            'password.confirmed' => 'As senhas precisam ser iguais.',
            'password.regex' => 'A senha deve ter até 72 bytes e não pode conter caracteres nulos.',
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

        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return to_route('verification.notice')->with('verification-status', 'failed');
        }

        return to_route('verification.notice')->with('verification-status', 'sent');
    }
}
