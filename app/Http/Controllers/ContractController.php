<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdministrator = $user->isSystemAdministrator();
        $query = $isAdministrator ? Contract::query() : $user->contracts();

        return view('contracts', [
            'contracts' => $query->select('contracts.id', 'contracts.number', 'contracts.title')->orderBy('number')->simplePaginate(25),
            'isAdministrator' => $isAdministrator,
            'roleLabels' => Contract::ASSIGNMENT_ROLES,
        ]);
    }

    public function show(Contract $contract): View
    {
        return view('contract', [
            'contract' => $contract,
            'hasWorkbook' => Storage::disk('local')->fileExists($contract->sourceWorkbookPath()),
            'sourceItemCount' => collect($contract->source_rows)->whereNotNull('price_code')->count(),
        ]);
    }

    public function update(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ], attributes: ['title' => 'título']);

        $contract->update($validated);

        if ($contract->wasChanged('title')) {
            Log::notice('Contract title changed.', [
                'actor_user_id' => $request->user()->getKey(),
                'contract_id' => $contract->getKey(),
            ]);
        }

        return to_route('contracts.show', $contract)->with('contract-status', 'Contrato atualizado.');
    }

    public function download(Contract $contract): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = $contract->sourceWorkbookPath();

        abort_unless($disk->fileExists($path), 404);

        return $disk->download($path, 'planilha-origem.xlsx', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
