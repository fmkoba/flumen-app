<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContractAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_lists_only_assigned_contracts_and_links_to_details(): void
    {
        $user = User::factory()->create();
        $assigned = Contract::factory()->create(['title' => 'Obras <Norte>']);
        $other = Contract::factory()->create(['title' => 'Contrato reservado']);
        $user->contracts()->attach($assigned, ['assignment_role' => 'planning']);

        $this->actingAs($user)->get(route('dashboard'))->assertSee(route('contracts.index'));
        $this->get(route('contracts.index'))->assertOk()
            ->assertSee(route('contracts.show', $assigned))
            ->assertSee('Obras <Norte>')
            ->assertSee('Planejamento')
            ->assertDontSee('Obras <Norte>', escape: false)
            ->assertDontSee($other->title);
        $this->get(route('contracts.show', $assigned))->assertOk()
            ->assertSee($assigned->number)
            ->assertDontSee('Salvar título')
            ->assertDontSee('Baixar planilha de origem');
    }

    public function test_user_cannot_view_download_or_edit_an_unassigned_contract(): void
    {
        $user = User::factory()->create();
        $assigned = Contract::factory()->create();
        $other = Contract::factory()->create();
        $user->contracts()->attach($assigned, ['assignment_role' => 'inspection']);
        Storage::fake('local')->put($other->sourceWorkbookPath(), 'Private workbook');

        $this->actingAs($user)->get(route('contracts.show', $other))->assertNotFound();
        $this->get(route('contracts.workbook', $other))->assertNotFound();
        $this->patch(route('contracts.update', $other), ['title' => 'Título indevido'])->assertNotFound();
        $this->assertSame($other->title, $other->fresh()->title);
    }

    /** @return array<string, array{string, string}> */
    public static function assignmentRoles(): array
    {
        return [
            'planning' => ['planning', 'Planejamento'],
            'inspection' => ['inspection', 'Fiscalização'],
            'validation' => ['validation', 'Validação'],
        ];
    }

    #[DataProvider('assignmentRoles')]
    public function test_assigned_role_can_view_and_download_but_cannot_update(string $role, string $label): void
    {
        $user = User::factory()->create();
        $contract = Contract::factory()->create();
        $user->contracts()->attach($contract, ['assignment_role' => $role]);
        $disk = Storage::fake('local');
        $disk->put($contract->sourceWorkbookPath(), 'Source workbook');

        $this->actingAs($user)->get(route('contracts.index'))->assertOk()->assertSee($label);
        $this->get(route('contracts.show', $contract))->assertOk()
            ->assertSee(route('contracts.workbook', $contract));
        $this->get(route('contracts.workbook', ['contract' => $contract, 'path' => 'elsewhere.xlsx']))
            ->assertOk()->assertDownload('planilha-origem.xlsx')->assertStreamedContent('Source workbook');
        $this->patch(route('contracts.update', $contract), ['title' => 'Título indevido'])->assertForbidden();
        $this->assertSame($contract->title, $contract->fresh()->title);

        $disk->delete($contract->sourceWorkbookPath());
        $this->get(route('contracts.workbook', $contract))->assertNotFound();
    }

    public function test_system_administrator_can_access_every_contract_and_change_its_title(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $contract = Contract::factory()->create(['title' => 'Contrato principal']);
        $other = Contract::factory()->create(['title' => 'Outro contrato']);
        Storage::fake('local')->put($contract->sourceWorkbookPath(), 'Source workbook');

        $this->actingAs($admin)->get(route('contracts.index'))->assertOk()
            ->assertSee('Todos os contratos')
            ->assertSee($contract->title)
            ->assertSee($other->title);
        $this->get(route('contracts.show', $contract))->assertOk()->assertSee('Salvar título');
        $this->get(route('contracts.workbook', $contract))->assertDownload('planilha-origem.xlsx');
        $this->patch(route('contracts.update', $contract), ['title' => ['invalid']])->assertSessionHasErrors('title');
        $this->assertSame($contract->title, $contract->fresh()->title);

        $this->patch(route('contracts.update', $contract), ['title' => 'Título atualizado', 'number' => 'CT 999'])
            ->assertRedirectToRoute('contracts.show', $contract)
            ->assertSessionHas('contract-status', 'Contrato atualizado.');
        $this->get(route('contracts.show', $contract))->assertSee('Título atualizado');
        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id, 'title' => 'Título atualizado', 'number' => $contract->number,
        ]);
    }

    public function test_verification_and_suspension_override_system_administrator_access(): void
    {
        $contract = Contract::factory()->create();
        $unverified = User::factory()->unverified()->create(['is_super_admin' => true]);
        $suspended = User::factory()->create(['is_super_admin' => true, 'suspended_at' => now()]);

        $this->get(route('contracts.index'))->assertRedirectToRoute('login');
        $this->actingAs($unverified)->get(route('contracts.show', $contract))->assertRedirectToRoute('verification.notice');
        $this->actingAs($suspended)->patch(route('contracts.update', $contract), ['title' => 'Título indevido'])
            ->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->assertSame($contract->title, $contract->fresh()->title);
    }

    public function test_artisan_can_change_or_revoke_assignments(): void
    {
        $user = User::factory()->create(['email' => 'leitor@example.test']);
        $unverified = User::factory()->unverified()->create();
        $number = 'CT 123-26';
        $contract = Contract::factory()->create(['number' => $number]);

        $this->artisan('contracts:access', ['number' => $number, 'email' => $unverified->email, 'role' => 'inspection'])
            ->assertFailed();
        $this->assertDatabaseMissing('contract_user', ['user_id' => $unverified->id]);

        $assignment = ['number' => $number, 'email' => 'LEITOR@example.test'];
        $this->artisan('contracts:access', $assignment + ['role' => 'planning'])->assertSuccessful();
        $this->actingAs($user)->get(route('contracts.index'))->assertOk()->assertSee('Planejamento');
        $this->artisan('contracts:access', $assignment + ['role' => 'validation'])->assertSuccessful();
        $this->get(route('contracts.index'))->assertOk()->assertSee('Validação')->assertDontSee('Planejamento');
        $this->artisan('contracts:access', $assignment + ['role' => 'revoke'])->assertSuccessful();
        $this->get(route('contracts.show', $contract))->assertNotFound();
        $this->get(route('contracts.index'))->assertSee('Nenhum contrato atribuído à sua conta.');
    }

    public function test_existing_assignment_without_a_business_role_keeps_read_access_only(): void
    {
        $user = User::factory()->create();
        $contract = Contract::factory()->create();
        $user->contracts()->attach($contract);

        $this->actingAs($user)->get(route('contracts.index'))->assertOk()->assertSee('Função pendente');
        $this->get(route('contracts.show', $contract))->assertOk();
        $this->patch(route('contracts.update', $contract), ['title' => 'Título indevido'])->assertForbidden();
    }
}
