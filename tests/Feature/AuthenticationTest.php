<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_open_the_home_and_account_forms(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('register'))
            ->assertSee(route('login'))
            ->assertSee('Em migração para a web');

        $this->get(route('register'))->assertOk()->assertSee('Confirme a senha');
        $this->get(route('login'))->assertOk()->assertSee('Entre na sua conta');
    }

    public function test_a_visitor_can_register_and_open_their_account_area(): void
    {
        $password = 'uma senha longa de teste';

        $this->post(route('register.store'), [
            'name' => 'Ana Silva',
            'email' => 'Ana@Example.com',
            'password' => $password,
            'password_confirmation' => $password,
            'email_verified_at' => now(),
        ])->assertRedirectToRoute('dashboard');

        $user = User::where('email', 'ana@example.com')->sole();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNull($user->email_verified_at);
        $this->get(route('dashboard'))->assertOk()->assertSee('Olá, Ana Silva.');
        $this->get(route('register'))->assertRedirectToRoute('dashboard');
    }

    public function test_registration_rejects_an_existing_email_even_when_case_differs(): void
    {
        $user = User::factory()->create(['email' => 'Ana@Example.com']);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Outra pessoa',
            'email' => 'ana@example.com',
            'password' => 'uma senha longa de teste',
            'password_confirmation' => 'uma senha longa de teste',
        ])->assertRedirectToRoute('register')->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registration_requires_a_matching_password_and_enforces_the_bcrypt_byte_limit(): void
    {
        $password = str_repeat('á', 37);

        $account = [
            'name' => 'Ana Silva',
            'email' => 'ana@example.com',
            'password' => $password,
        ];

        $this->post(route('register.store'), $account + [
            'password_confirmation' => 'outra senha de teste',
        ])->assertSessionHasErrors(['password' => 'As senhas precisam ser iguais.']);

        $this->post(route('register.store'), $account + ['password_confirmation' => $password])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseEmpty('users');
    }

    public function test_a_guest_can_sign_in_with_an_existing_account_and_then_sign_out(): void
    {
        $user = User::factory()->create(['email' => 'Ana@Example.com']);

        $this->get(route('dashboard'))->assertRedirectToRoute('login');

        $this->post(route('login.store'), [
            'email' => 'ana@example.com',
            'password' => 'password',
        ])->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
    }

    public function test_invalid_credentials_are_rejected_and_repeated_attempts_are_throttled(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'senha incorreta',
            ])->assertRedirectToRoute('login')->assertSessionHasErrors([
                'email' => 'E-mail ou senha inválidos.',
            ]);
        }

        $this->post(route('login.store'), [
            'email' => strtoupper($user->email),
            'password' => 'password',
        ])->assertTooManyRequests();

        $this->assertGuest();
    }
}
