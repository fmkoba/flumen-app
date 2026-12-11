@extends('layout')

@section('content')
    <div class="page-width pb-14 pt-8 sm:pb-18 sm:pt-11">
        <section class="hero" aria-labelledby="home-title">
            <div class="hero-copy">
                <p class="eyebrow text-hero-copy">Flumen · Saneamento e infraestrutura</p>
                <h1 id="home-title">Gestão contratual <span>de ponta a ponta.</span></h1>
                <p class="hero-description">A nova versão web do Sistema de Gestão Contratual, da planilha do contrato à medição da obra.</p>
                <div class="flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="button button-on-dark">Minha área <span aria-hidden="true">↗</span></a>
                    @else
                        <a href="{{ route('register') }}" class="button button-on-dark">Criar minha conta <span aria-hidden="true">↗</span></a>
                        <a href="{{ route('login') }}" class="button button-light">Entrar</a>
                    @endauth
                </div>
            </div>
            {{-- Blue Plains, Duane Lempke, CC0. https://commons.wikimedia.org/wiki/File:BluePlainsWaste-4126-022022.jpg --}}
            <div class="hero-photo" aria-hidden="true">
                <img src="{{ asset('blue-plains.webp') }}" alt="" width="1600" height="718" fetchpriority="high">
            </div>
        </section>

        <section class="mt-11 sm:mt-15" aria-labelledby="migration-title">
            <h2 id="migration-title" class="section-title">Em migração para a web</h2>
            <div class="mt-5 grid gap-3 md:grid-cols-3">
                <article class="feature">
                    <h3>Contratos</h3>
                    <p>Cadastro contratual, planilha de itens e estrutura analítica do projeto (EAP).</p>
                </article>
                <article class="feature">
                    <h3>Planejamento</h3>
                    <p>Cronograma, avanço físico e acompanhamento financeiro da obra.</p>
                </article>
                <article class="feature">
                    <h3>Medições</h3>
                    <p>Quantidades executadas, memória de cálculo e avaliação da contratada (FAC).</p>
                </article>
            </div>
        </section>
    </div>
@endsection
