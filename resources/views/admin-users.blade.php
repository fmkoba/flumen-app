@extends('layout')

@section('title', 'Gerenciar usuários')

@section('content')
    <div class="page-width py-10 sm:py-14">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="section-title">Gerenciar usuários</h1>
            <a class="nav-link text-accent" href="{{ route('dashboard') }}">Voltar para minha área</a>
        </div>

        @if (session('user-status'))
            <p class="mt-4 rounded-lg bg-pale px-4 py-3 text-sm" role="status">{{ session('user-status') }}</p>
        @endif

        <form class="mt-6 flex flex-wrap items-end gap-3" method="GET" action="{{ route('admin.users.index') }}">
            <div class="field w-full sm:w-80">
                <label for="search">Nome ou e-mail</label>
                <input id="search" name="search" type="search" value="{{ $search }}" maxlength="100">
            </div>
            <button type="submit" class="button button-primary">Buscar</button>
            @if ($search !== '')
                <a class="button button-outline" href="{{ route('admin.users.index') }}">Limpar busca</a>
            @endif
        </form>
        @error('search') <p class="field-error mt-2" role="alert">Informe até 100 caracteres para buscar.</p> @enderror

        <section class="mt-6 rounded-xl border border-line bg-white" aria-label="Contas cadastradas">
            <ul class="divide-y divide-line">
                @forelse ($users as $user)
                    <li class="grid min-w-0 gap-3 px-5 py-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] sm:items-center">
                        <div class="min-w-0">
                            <p class="wrap-anywhere font-semibold">{{ $user->name }}</p>
                            <p class="wrap-anywhere text-sm text-muted">{{ $user->email }}</p>
                        </div>

                        <div class="text-sm">
                            <p class="font-semibold {{ $user->suspended_at ? 'text-red-700' : 'text-ink' }}">
                                {{ $user->suspended_at ? 'Suspensa' : ($user->is_super_admin ? 'Administrador do sistema' : 'Ativa') }}
                            </p>
                            <p class="text-muted">{{ $user->hasVerifiedEmail() ? 'E-mail confirmado' : 'E-mail pendente' }}</p>
                        </div>

                        @unless ($user->is_super_admin)
                            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="justify-self-start sm:justify-self-end">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="suspended" value="{{ $user->suspended_at ? 0 : 1 }}">
                                <button type="submit" class="button button-outline button-small {{ $user->suspended_at ? 'text-accent' : 'text-red-700' }}"
                                    aria-label="{{ $user->suspended_at ? 'Reativar conta de' : 'Suspender conta de' }} {{ $user->name }}">
                                    {{ $user->suspended_at ? 'Reativar' : 'Suspender' }}
                                </button>
                            </form>
                        @endunless
                    </li>
                @empty
                    <li class="p-5 text-muted">Nenhum usuário encontrado.</li>
                @endforelse
            </ul>
        </section>

        @if ($users->hasPages())
            <nav aria-label="Páginas de usuários" class="mt-5 flex flex-wrap items-center gap-3">
                @unless ($users->onFirstPage())
                    <a href="{{ $users->previousPageUrl() }}" class="button button-outline button-small" rel="prev">Anterior</a>
                @endunless
                <span class="text-sm text-muted">Página {{ $users->currentPage() }} de {{ $users->lastPage() }}</span>
                @if ($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}" class="button button-outline button-small" rel="next">Próxima</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
