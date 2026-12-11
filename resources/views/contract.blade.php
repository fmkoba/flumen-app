@extends('layout')

@section('title', 'Detalhes do contrato')

@section('content')
    <div class="page-width py-10 sm:py-14">
        <a class="nav-link text-accent" href="{{ route('contracts.index') }}">Voltar para a lista de contratos</a>

        <section class="form-card mt-6 max-w-2xl" aria-labelledby="contract-title">
            @if ($contract->title !== $contract->number)
                <p class="wrap-anywhere text-sm text-muted">Contrato {{ $contract->number }}</p>
            @endif
            <h1 id="contract-title" class="section-title mt-2 wrap-anywhere">{{ $contract->title }}</h1>

            @if (session('contract-status'))
                <p class="mt-4 text-sm" role="status">{{ session('contract-status') }}</p>
            @endif

            @if ($hasWorkbook)
                <a class="button button-outline mt-5" href="{{ route('contracts.workbook', $contract) }}">Baixar planilha de origem</a>
            @endif

            @if ($contract->source_total_cents !== null)
                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-muted">Valor contratual na planilha</dt>
                        <dd class="font-semibold">R$ {{ number_format($contract->source_total_cents / 100, 2, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">Itens importados</dt>
                        <dd class="font-semibold">{{ $sourceItemCount }}</dd>
                    </div>
                </dl>
            @endif

            @can('update', $contract)
                <form method="POST" action="{{ route('contracts.update', $contract) }}" class="mt-6 grid gap-4 border-t border-line pt-6">
                    @csrf
                    @method('PATCH')

                    <div class="field">
                        <label for="title">Título</label>
                        <input id="title" name="title" value="{{ is_string(old('title')) ? old('title') : $contract->title }}" required maxlength="255"
                            @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                        @error('title') <p class="field-error" id="title-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="button button-primary justify-self-start">Salvar título</button>
                </form>
            @endcan
        </section>
    </div>
@endsection
