@extends('layout')

@section('title', 'Confirme seu e-mail')

@section('content')
    <div class="page-width py-10 sm:py-16">
        <section class="form-card max-w-2xl" aria-labelledby="verification-title">
            <h1 id="verification-title" class="section-title">Confirme seu e-mail</h1>
            <p class="mt-3 text-muted">
                Para ativar a conta, confirme o endereço
                <strong class="wrap-anywhere text-ink">{{ auth()->user()->email }}</strong>
                pelo link no e-mail.
            </p>

            @if (session('verification-status') === 'sent')
                <p class="mt-4 text-sm text-ink" role="status">Enviamos o link de confirmação. Confira também a pasta de spam.</p>
            @elseif (session('verification-status') === 'failed')
                <p class="mt-4 text-sm text-red-700" role="alert">Não foi possível enviar o e-mail. Tente reenviar em instantes.</p>
            @endif

            <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
                @csrf
                <button type="submit" class="button button-primary">Reenviar e-mail</button>
            </form>
        </section>
    </div>
@endsection
