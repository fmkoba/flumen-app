<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ContractRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_registers_a_contract_from_an_xlsx_and_can_download_the_original(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $disk = Storage::fake('local');
        $file = $this->workbook('03172_23.xlsx');
        $original = file_get_contents($file->getPathname());

        $this->actingAs($admin)->get(route('contracts.index'))->assertSee('Incluir contrato');
        $this->get(route('contracts.create'))->assertOk()->assertSee('Planilha SPO (.xlsx)');
        $response = $this->post(route('contracts.store'), ['workbook' => $file]);

        $contract = Contract::query()->sole();
        $response->assertRedirectToRoute('contracts.show', $contract);
        $this->assertSame('CT 03172-23', $contract->number);
        $this->assertSame(123_461, $contract->source_total_cents);
        $this->assertSame([
            ['classification' => '01000000', 'description' => 'Serviços'],
            ['classification' => '01000001', 'description' => 'Item de teste', 'price_code' => '0042',
                'unit' => 'm', 'quantity' => '2.5', 'unit_price' => '493.826', 'total' => '1234.565'],
            ['classification' => '01000002', 'description' => 'Complemento', 'price_code' => '0043',
                'unit' => 'm', 'quantity' => '1', 'unit_price' => '0.04', 'total' => '0.04'],
        ], $contract->source_rows);
        $this->assertSame($original, $disk->get($contract->sourceWorkbookPath()));
        $this->get(route('contracts.show', $contract))->assertOk()->assertSee('R$ 1.234,61');
        $this->get(route('contracts.workbook', $contract))->assertDownload('planilha-origem.xlsx')
            ->assertStreamedContent($original);
    }

    public function test_only_system_administrators_can_open_or_submit_the_upload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('contracts.create'))->assertForbidden();
        $this->post(route('contracts.store'), ['workbook' => $this->workbook('03172_23.xlsx')])->assertForbidden();
        $this->assertDatabaseCount('contracts', 0);
    }

    public function test_registration_requires_a_number_when_it_cannot_be_inferred_and_rejects_duplicates(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $disk = Storage::fake('local');

        $this->actingAs($admin)->post(route('contracts.store'), ['workbook' => $this->workbook('planilha.xlsx')])
            ->assertSessionHasErrors('number');
        $this->post(route('contracts.store'), ['number' => '456-26', 'workbook' => $this->workbook('planilha.xlsx')])
            ->assertSessionDoesntHaveErrors();
        $this->post(route('contracts.store'), ['workbook' => $this->workbook('00456_26.xlsx')])
            ->assertSessionHasErrors('number');

        $this->assertDatabaseCount('contracts', 1);
        $this->assertCount(1, $disk->allFiles('contracts'));
    }

    public function test_upload_cannot_duplicate_an_existing_contract_without_a_workbook(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        Contract::factory()->create(['number' => 'CT 456-26']);
        $disk = Storage::fake('local');

        $this->actingAs($admin)->post(route('contracts.store'), ['workbook' => $this->workbook('00456_26.xlsx')])
            ->assertSessionHasErrors('number');

        $this->assertDatabaseCount('contracts', 1);
        $this->assertSame([], $disk->allFiles('contracts'));
    }

    public function test_invalid_workbooks_leave_the_registry_and_storage_empty(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $disk = Storage::fake('local');

        $this->actingAs($admin)->post(route('contracts.store'), [
            'workbook' => UploadedFile::fake()->createWithContent('456_26.xlsx', '<table></table>'),
        ])->assertSessionHasErrors('workbook');

        $this->post(route('contracts.store'), [
            'workbook' => $this->workbook('456_26.xlsx', validHeaders: false),
        ])->assertSessionHasErrors('workbook');

        $this->assertDatabaseCount('contracts', 0);
        $this->assertSame([], $disk->allFiles('contracts'));
    }

    private function workbook(string $filename, bool $validHeaders = true): UploadedFile
    {
        $file = UploadedFile::fake()->create($filename);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file->getPathname(), ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('[Content_Types].xml', <<<'XML'
            <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                <Default Extension="xml" ContentType="application/xml"/>
                <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
                <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
            </Types>
            XML);
        $zip->addFromString('_rels/.rels', <<<'XML'
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
            </Relationships>
            XML);
        $zip->addFromString('xl/workbook.xml', <<<'XML'
            <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
                <sheets><sheet name="SPO" sheetId="1" r:id="rId1"/></sheets>
            </workbook>
            XML);
        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
                <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
            </Relationships>
            XML);

        $columns = ['Classificação', 'Descrição', 'Nº preço', 'Unidade', 'Quantidade', 'Preço unitário', $validHeaders ? 'Valor total' : 'Cabeçalho inesperado'];
        $header = '';
        foreach ($columns as $index => $column) {
            $header .= sprintf('<c r="%s1" t="inlineStr"><is><t>%s</t></is></c>', chr(65 + $index), $column);
        }

        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><r><t>Item de </t></r><r><t>teste</t></r></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', <<<XML
            <worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>
                <row r="1">{$header}</row>
                <row r="2"><c r="A2"><v>1000000</v></c><c r="B2" t="inlineStr"><is><t>Serviços</t></is></c></row>
                <row r="3">
                    <c r="A3"><v>1000001</v></c><c r="B3" t="s"><v>0</v></c>
                    <c r="C3" t="inlineStr"><is><t>0042</t></is></c><c r="D3" t="inlineStr"><is><t>m</t></is></c>
                    <c r="E3"><v>2.5E0</v></c><c r="F3"><v>493.826</v></c>
                    <c r="G3" t="inlineStr"><is><t>1.234,565</t></is></c>
                </row>
                <row r="4">
                    <c r="A4" t="inlineStr"><is><t>01000002</t></is></c><c r="B4" t="inlineStr"><is><t>Complemento</t></is></c>
                    <c r="C4" t="inlineStr"><is><t>0043</t></is></c><c r="D4" t="inlineStr"><is><t>m</t></is></c>
                    <c r="E4"><v>1</v></c><c r="F4"><v>0.04</v></c><c r="G4"><v>0.04</v></c>
                </row>
            </sheetData></worksheet>
            XML);
        $this->assertTrue($zip->close());

        return $file;
    }
}
