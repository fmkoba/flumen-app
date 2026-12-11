@extends('layout')

@section('title', 'Incluir contrato')

@section('content')
    <div class="page-width py-10 sm:py-14">
        <a class="nav-link text-accent" href="{{ route('contracts.index') }}">Voltar para a lista de contratos</a>

        <section class="form-card mt-6 max-w-2xl" aria-labelledby="registration-title">
            <h1 id="registration-title" class="section-title">Incluir contrato</h1>

            <form class="mt-6 grid gap-4" method="POST" action="{{ route('contracts.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="field">
                    <label for="workbook">Planilha SPO (.xlsx)</label>
                    <input id="workbook" name="workbook" type="file" required accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        @error('workbook') aria-invalid="true" aria-describedby="workbook-help workbook-error" @else aria-describedby="workbook-help" @enderror>
                    <p id="workbook-help" class="text-sm text-muted">Envie um arquivo de até {{ $workbookLimit }} com as colunas Classificação, Descrição, Nº preço, Unidade, Quantidade, Preço unitário e Valor total.</p>
                    @error('workbook') <p id="workbook-error" class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="number">Número do contrato</label>
                    <input id="number" name="number" value="{{ is_string(old('number')) ? old('number') : '' }}" maxlength="80"
                        @error('number') aria-invalid="true" aria-describedby="number-help number-error" @else aria-describedby="number-help" @enderror>
                    <p id="number-help" class="text-sm text-muted">Preencha se o nome do arquivo não indicar o número do contrato. Por exemplo, 03172_23.xlsx identifica CT 03172-23.</p>
                    @error('number') <p id="number-error" class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="button button-primary justify-self-start">Cadastrar contrato</button>
            </form>
        </section>
    </div>
@endsection
