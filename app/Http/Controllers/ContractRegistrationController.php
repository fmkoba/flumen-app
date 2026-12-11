<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\SpoWorkbook;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ContractRegistrationController extends Controller
{
    private const int MAX_WORKBOOK_KIB = 8192;

    public function create(): View
    {
        $limit = min(self::MAX_WORKBOOK_KIB, (int) floor(UploadedFile::getMaxFilesize() / 1024));

        return view('contract-create', ['workbookLimit' => $limit >= 1024
            ? number_format($limit / 1024, $limit % 1024 === 0 ? 0 : 2, ',', '.').' MB'
            : $limit.' KB']);
    }

    public function store(Request $request, SpoWorkbook $workbook): RedirectResponse
    {
        $validated = $request->validate([
            'workbook' => ['required', 'file', 'extensions:xlsx', 'max:'.self::MAX_WORKBOOK_KIB],
            'number' => ['nullable', 'string', 'max:80'],
        ], messages: [
            'workbook.required' => 'Selecione uma planilha SPO.',
            'workbook.file' => 'Selecione um arquivo válido.',
            'workbook.extensions' => 'Selecione um arquivo com a extensão .xlsx.',
            'workbook.max' => 'O arquivo excede o limite de tamanho aceito.',
            'workbook.uploaded' => 'Não foi possível receber o arquivo. Confira o tamanho da planilha e tente novamente.',
        ], attributes: ['number' => 'número do contrato']);

        $file = $validated['workbook'];
        $input = $validated['number'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        if (preg_match('/\A(?:CT\s*)?([0-9]+)[ _.-]+([0-9]{2})\z/i', $input, $parts)) {
            $number = 'CT '.$parts[1].'-'.$parts[2];
        } elseif (isset($validated['number']) && preg_match('/\A(?:CT\s+)?([\p{L}0-9][\p{L}0-9 ._-]{0,74})(?<![. ])\z/iu', $input, $parts)) {
            $number = 'CT '.$parts[1];
        } else {
            throw ValidationException::withMessages(['number' => 'Informe um número de contrato válido.']);
        }

        if (mb_strlen($number) > 80) {
            throw ValidationException::withMessages(['number' => 'O número do contrato deve ter no máximo 80 caracteres.']);
        }

        $numberKey = Contract::numberKey($number);
        if (Contract::query()->where('source_number_key', $numberKey)->exists()
            || Contract::query()->whereNull('source_number_key')->select('number')->cursor()
                ->contains(fn (Contract $contract): bool => Contract::numberKey($contract->number) === $numberKey)) {
            throw ValidationException::withMessages(['number' => 'Já existe um contrato com esse número.']);
        }

        abort_unless(class_exists(\ZipArchive::class) && class_exists(\DOMDocument::class), 503, 'A leitura de XLSX está indisponível.');

        try {
            $source = $workbook->read($file->getPathname());
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['workbook' => $exception->getMessage()]);
        }

        $disk = Storage::disk('local');
        $path = $disk->putFileAs('contracts/uploads', $file, Str::uuid().'.xlsx');
        if ($path === false) {
            throw ValidationException::withMessages(['workbook' => 'Não foi possível guardar a planilha. Tente novamente.']);
        }

        try {
            $contract = Contract::query()->create([
                'number' => $number,
                'title' => $number,
                'source_number_key' => $numberKey,
                'source_workbook_path' => $path,
                'source_rows' => $source['rows'],
                'source_total_cents' => $source['total_cents'],
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['number' => 'Já existe um contrato com esse número.']);
            }

            throw $exception;
        }

        Log::notice('Contract registered from an SPO workbook.', [
            'actor_user_id' => $request->user()->getKey(),
            'contract_id' => $contract->getKey(),
        ]);

        return to_route('contracts.show', $contract)->with('contract-status', 'Contrato cadastrado.');
    }
}
