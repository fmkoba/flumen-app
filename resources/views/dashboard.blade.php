@extends('layout')

@section('title', 'Minha área')

@section('content')
    <div class="page-width py-10 sm:py-16">
        <section class="form-card max-w-2xl" aria-labelledby="dashboard-title">
            <h1 id="dashboard-title" class="section-title wrap-anywhere">Olá, {{ auth()->user()->name }}.</h1>
            <p class="mt-3 text-muted">Sua conta está ativa. Os módulos de contratos, planejamento e medições estão em migração para a web.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a class="button button-outline" href="{{ route('settings') }}">Configurações da conta</a>
                @can('manage-users')
                    <a class="button button-primary" href="{{ route('admin.users.index') }}">Gerenciar usuários</a>
                @endcan
            </div>
        </section>
    </div>
@endsection
