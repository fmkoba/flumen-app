@extends('layout')

@section('title', $registering ? 'Criar conta' : 'Entrar')

@section('content')
    <div class="page-width grid max-w-[61rem] items-stretch gap-4 py-8 md:grid-cols-[1fr_1.1fr] md:py-13">
        <aside class="account-photo hidden md:flex" aria-hidden="true">
            <img src="{{ asset('blue-plains.webp') }}" alt="" width="1600" height="718">
            <p>Gestão contratual<br>para saneamento<br>e infraestrutura.</p>
        </aside>
        <section class="form-card" aria-labelledby="account-title">
            <h1 id="account-title" class="section-title">{{ $registering ? 'Crie sua conta' : 'Entre na sua conta' }}</h1>
            <form action="{{ route($registering ? 'register.store' : 'login.store') }}" method="POST" class="mt-6 grid gap-4">
                @csrf

                @if ($registering)
                    <div class="field">
                        <label for="name">Nome completo</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="255"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('name') <p class="field-error" id="name-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="field">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="{{ $registering ? 'email' : 'username' }}" required maxlength="255"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p class="field-error" id="email-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password">Senha</label>
                    <input id="password" name="password" type="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" required
                        @if ($registering) minlength="12" @endif
                        @error('password') aria-invalid="true" @enderror
                        @if ($registering || $errors->has('password')) aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}" @endif>
                    @error('password')
                        <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                    @else
                        @if ($registering)
                            <p id="password-hint" class="text-sm text-muted">Use pelo menos 12 caracteres.</p>
                        @endif
                    @enderror
                </div>

                @if ($registering)
                    <div class="field">
                        <label for="password_confirmation">Confirme a senha</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
                    </div>
                @endif

                <button type="submit" class="button button-primary mt-1 w-full">
                    {{ $registering ? 'Criar conta' : 'Entrar' }}
                </button>
            </form>

            <p class="mt-6 text-sm text-muted">
                @if ($registering)
                    Já tem uma conta? <a class="text-link" href="{{ route('login') }}">Entrar</a>
                @else
                    Ainda não tem conta? <a class="text-link" href="{{ route('register') }}">Criar conta</a>
                @endif
            </p>
        </section>
    </div>
@endsection
