<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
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

    public function test_registration_requires_email_confirmation_before_opening_the_dashboard(): void
    {
        $password = 'uma senha longa de teste';

        $this->post(route('register.store'), [
            'name' => 'Ana Silva',
            'email' => 'Ana@Example.com',
            'password' => $password,
            'password_confirmation' => $password,
            'email_verified_at' => now(),
        ])->assertRedirectToRoute('verification.notice')->assertSessionHas('verification-status', 'sent');

        $user = User::where('email', 'ana@example.com')->sole();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNull($user->email_verified_at);
        $this->get(route('dashboard'))->assertRedirectToRoute('verification.notice');
        $this->get(route('settings'))->assertRedirectToRoute('verification.notice');
        $this->get(route('verification.notice'))->assertOk()->assertSee('ana@example.com');

        $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Confirme seu e-mail no Flumen', $mail->getSubject());
        $this->assertSame($user->email, $mail->getTo()[0]->getAddress());
        $this->assertStringContainsString('lang="pt-BR"', $mail->getHtmlBody());
        $this->assertStringContainsString('flumen-logo.png', $mail->getHtmlBody());
        $this->assertStringContainsString('Confirmar meu e-mail', $mail->getHtmlBody());
        $this->assertSame(1, preg_match('~^https?://\S+$~m', $mail->getTextBody(), $link));
        $this->assertStringContainsString('href="'.e($link[0]).'"', $mail->getHtmlBody());
        $this->get($link[0])->assertRedirectToRoute('dashboard');

        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->get(route('dashboard'))->assertOk()->assertSee('Olá, Ana Silva.');
        $this->get(route('register'))->assertRedirectToRoute('dashboard');
    }

    public function test_an_unverified_user_can_retry_when_the_first_email_fails(): void
    {
        Event::listen(MessageSending::class, function (): void {
            throw new TransportException('Test transport unavailable.');
        });

        $password = 'uma senha longa de teste';
        $this->post(route('register.store'), [
            'name' => 'Ana Silva',
            'email' => 'ana@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirectToRoute('verification.notice')->assertSessionHas('verification-status', 'failed');

        $user = User::where('email', 'ana@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->get(route('verification.notice'))->assertSee('Não foi possível enviar o e-mail.');

        Notification::fake();
        $this->post(route('verification.send'))
            ->assertRedirectToRoute('verification.notice')->assertSessionHas('verification-status', 'sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verification_rejects_expired_links_and_links_for_another_account(): void
    {
        $user = User::factory()->unverified()->create();
        $otherUser = User::factory()->unverified()->create();
        $link = (new VerifyEmail)->toMail($user)->actionUrl;

        $this->actingAs($otherUser)->get($link)->assertForbidden();
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        $this->assertFalse($otherUser->refresh()->hasVerifiedEmail());

        $this->travel(61)->minutes();
        $this->flushSession();
        $this->actingAs($user)->get($link)->assertForbidden();
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
    }

    public function test_password_change_requires_the_current_password_and_replaces_it(): void
    {
        $user = User::factory()->create();
        $password = 'uma nova senha de teste';
        $newPassword = [
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $this->get(route('settings'))->assertRedirectToRoute('login');
        $this->actingAs($user)->get(route('settings'))->assertOk()->assertSee('Alterar senha');
        $this->from(route('settings'))->put(route('settings.password.update'), $newPassword + [
            'current_password' => 'senha incorreta',
        ])->assertRedirectToRoute('settings')->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));

        $this->put(route('settings.password.update'), $newPassword + [
            'current_password' => 'password',
        ])->assertRedirectToRoute('settings');

        $this->assertTrue(Hash::check($password, $user->refresh()->password));
        $this->get(route('settings'))->assertOk()->assertSee('Senha atualizada com sucesso.');
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])
            ->assertRedirectToRoute('dashboard');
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
