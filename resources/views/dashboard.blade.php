@extends('layout')

@section('title', 'Minha área')

@section('content')
    <div class="page-width py-10 sm:py-16">
        <section class="form-card max-w-2xl" aria-labelledby="dashboard-title">
            <h1 id="dashboard-title" class="section-title wrap-anywhere">Olá, {{ auth()->user()->name }}.</h1>
            <p class="mt-3 text-muted">Sua conta está ativa. Os módulos de contratos, planejamento e medições estão em migração para a web.</p>
            <a class="button button-outline mt-6" href="{{ route('settings') }}">Configurações da conta</a>
        </section>
    </div>
@endsection
