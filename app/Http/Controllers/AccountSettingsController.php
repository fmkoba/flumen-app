<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountSettingsController extends Controller
{
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'regex:/\A[^\x00]{1,72}\z/', 'current_password'],
            'password' => ['bail', 'required', 'string', 'min:12', 'confirmed', 'regex:/\A[^\x00]{1,72}\z/'],
        ], [
            'current_password.*' => 'Informe sua senha atual corretamente.',
            'password.required' => 'Escolha uma nova senha.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'Use pelo menos 12 caracteres na nova senha.',
            'password.confirmed' => 'As senhas precisam ser iguais.',
            'password.regex' => 'A senha deve ter até 72 bytes e não pode conter caracteres nulos.',
        ]);

        $request->user()->update(['password' => $validated['password']]);
        $request->session()->regenerate(true);

        return to_route('settings')->with('password-updated', true);
    }
}
