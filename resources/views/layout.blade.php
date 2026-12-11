<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Gestão contratual') · Flumen</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
        <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="flex min-h-screen flex-col bg-paper text-ink antialiased">
        <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
        <header class="border-b border-line bg-white">
            <div class="page-width flex min-h-17 flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center" aria-label="Flumen Hydrotech, início">
                    <img src="{{ asset('flumen-logo.png') }}" alt="" width="700" height="198" class="h-auto w-30 sm:w-42">
                </a>

                <nav aria-label="Acesso à conta" class="flex items-center gap-4 sm:gap-6">
                    @auth
                        <a class="nav-link" href="{{ route('dashboard') }}">Minha área</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="button button-outline button-small">Sair</button>
                        </form>
                    @else
                        <a class="nav-link" href="{{ route('login') }}">Entrar</a>
                        <a class="button button-primary button-small" href="{{ route('register') }}">Criar conta</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main id="conteudo" class="flex-1" tabindex="-1">
            @yield('content')
        </main>

        <footer class="border-t border-line">
            <div class="page-width py-5 text-sm text-muted">Flumen · Gestão contratual</div>
        </footer>
    </body>
</html>
