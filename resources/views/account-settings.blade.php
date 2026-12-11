@extends('layout')

@section('title', 'Configurações da conta')

@section('content')
    <div class="page-width grid gap-4 py-10 sm:py-16">
        <h1 class="section-title">Configurações da conta</h1>
        <section class="form-card max-w-2xl" aria-labelledby="profile-title">
            <h2 id="profile-title" class="text-xl font-semibold">Dados da conta</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-muted">Nome</dt>
                    <dd class="wrap-anywhere">{{ auth()->user()->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted">E-mail confirmado</dt>
                    <dd class="wrap-anywhere">{{ auth()->user()->email }}</dd>
                </div>
            </dl>
        </section>

        <section class="form-card max-w-2xl" aria-labelledby="password-title">
            <h2 id="password-title" class="text-xl font-semibold">Alterar senha</h2>

            @if (session('password-updated'))
                <p class="mt-3 text-sm text-ink" role="status">Senha atualizada com sucesso.</p>
            @endif

            <form method="POST" action="{{ route('settings.password.update') }}" class="mt-4 grid gap-4">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="current_password">Senha atual</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                        @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror>
                    @error('current_password') <p class="field-error" id="current-password-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password">Nova senha</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12"
                        aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}"
                        @error('password') aria-invalid="true" @enderror>
                    @error('password')
                        <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                    @else
                        <p id="password-hint" class="text-sm text-muted">Use pelo menos 12 caracteres.</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirme a nova senha</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
                </div>

                <button type="submit" class="button button-primary mt-1 justify-self-start">Salvar nova senha</button>
            </form>
        </section>
    </div>
@endsection
