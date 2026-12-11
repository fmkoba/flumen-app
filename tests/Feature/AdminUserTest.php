<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_regular_users_cannot_manage_accounts(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->get(route('admin.users.index'))->assertRedirectToRoute('login');
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->patch(route('admin.users.update', $target), ['suspended' => true])->assertForbidden();
        $this->assertNull($target->refresh()->suspended_at);
    }

    public function test_super_admins_can_search_and_see_account_verification_status(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $matching = User::factory()->unverified()->create(['email' => 'projeto_1@example.test']);
        $other = User::factory()->create(['email' => 'projetoa1@example.test']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Administrador do sistema');

        $this->get(route('admin.users.index', ['search' => 'PROJETO_1']))
            ->assertOk()
            ->assertSee($matching->email)
            ->assertSee('E-mail pendente')
            ->assertDontSee($other->email);
    }

    public function test_super_admins_can_suspend_and_reactivate_users_but_cannot_suspend_super_admins(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $target = User::factory()->create();

        $this->actingAs($admin)->patch(route('admin.users.update', $admin), ['suspended' => true])
            ->assertForbidden();
        $this->assertNull($admin->refresh()->suspended_at);

        $this->patch(route('admin.users.update', $target), ['suspended' => true, 'is_super_admin' => true])
            ->assertRedirectToRoute('admin.users.index')->assertSessionHas('user-status', 'Conta suspensa.');
        $this->assertNotNull($target->refresh()->suspended_at);
        $this->assertFalse($target->is_super_admin);

        $this->patch(route('admin.users.update', $target), ['suspended' => false])
            ->assertRedirectToRoute('admin.users.index')->assertSessionHas('user-status', 'Conta reativada.');
        $this->assertNull($target->refresh()->suspended_at);
    }

    public function test_suspension_blocks_an_existing_session_and_new_sign_ins_until_reactivation(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'password'];

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $user->forceFill(['suspended_at' => now()])->save();

        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->forceFill(['suspended_at' => null])->save();
        $this->post(route('login.store'), $credentials)->assertRedirectToRoute('dashboard');
    }

    public function test_artisan_promotes_an_active_verified_account_only(): void
    {
        $candidate = User::factory()->create(['email' => 'ana@example.test']);
        $unverified = User::factory()->unverified()->create();
        $suspended = User::factory()->create(['suspended_at' => now()]);

        $this->artisan('users:promote', ['email' => $unverified->email])->assertFailed();
        $this->artisan('users:promote', ['email' => $suspended->email])->assertFailed();
        $this->assertFalse($unverified->refresh()->is_super_admin);
        $this->assertFalse($suspended->refresh()->is_super_admin);

        $this->artisan('users:promote', ['email' => 'ANA@example.test'])->assertSuccessful();
        $this->assertTrue($candidate->refresh()->is_super_admin);

        $this->artisan('users:promote', ['email' => $candidate->email])
            ->expectsOutput('A conta já tem acesso de administrador do sistema.')->assertSuccessful();
    }
}
