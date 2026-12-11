@extends('layout')

@section('title', $isAdministrator ? 'Todos os contratos' : 'Meus contratos')

@section('content')
    <div class="page-width py-10 sm:py-14">
        <div class="flex max-w-2xl flex-wrap items-center justify-between gap-4">
            <h1 class="section-title">{{ $isAdministrator ? 'Todos os contratos' : 'Meus contratos' }}</h1>
            @can('create', \App\Models\Contract::class)
                <a class="button button-primary" href="{{ route('contracts.create') }}">Incluir contrato</a>
            @endcan
        </div>

        <ul class="mt-6 max-w-2xl divide-y divide-line rounded-xl border border-line bg-white">
            @forelse ($contracts as $contract)
                <li>
                    <a class="block rounded-lg px-5 py-4 hover:bg-pale" href="{{ route('contracts.show', $contract) }}">
                        @if ($contract->title !== $contract->number)
                            <span class="block wrap-anywhere text-sm text-muted">{{ $contract->number }}</span>
                        @endif
                        <span class="wrap-anywhere font-semibold text-accent">{{ $contract->title }}</span>
                        @unless ($isAdministrator)
                            <span class="block text-sm text-muted">{{ $roleLabels[$contract->pivot->assignment_role] ?? 'Função pendente' }}</span>
                        @endunless
                    </a>
                </li>
            @empty
                <li class="p-5 text-muted">{{ $isAdministrator ? 'Nenhum contrato cadastrado.' : 'Nenhum contrato atribuído à sua conta.' }}</li>
            @endforelse
        </ul>

        @if ($contracts->hasPages())
            <nav aria-label="Páginas de contratos" class="mt-5 flex flex-wrap gap-3">
                @if ($contracts->previousPageUrl())
                    <a class="button button-outline button-small" href="{{ $contracts->previousPageUrl() }}" rel="prev">Anterior</a>
                @endif
                @if ($contracts->nextPageUrl())
                    <a class="button button-outline button-small" href="{{ $contracts->nextPageUrl() }}" rel="next">Próxima</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
