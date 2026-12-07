@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="max-w-7xl mx-auto space-y-8" x-data="{ tab: 'todos' }">
    <section class="relative overflow-hidden rounded-3xl bg-orange-500 text-white p-8 md:p-10 shadow-lg shadow-orange-500/30 border border-orange-500/70">
        <div class="absolute -top-10 -right-10 w-56 h-56 bg-white/15 rounded-full blur-2xl"></div>
        <div class="absolute -bottom-12 left-10 w-64 h-64 bg-orange-900/20 rounded-full blur-2xl"></div>

        <div class="relative grid md:grid-cols-2 gap-8 items-center">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/30 text-xs font-bold tracking-wide text-orange-50">
                    <i data-lucide="newspaper" class="w-3.5 h-3.5"></i>
                    FEED FACILITA
                </span>
                <h1 class="text-3xl md:text-5xl font-black leading-tight">Noticias que conectam ajuda, servicos e oportunidades.</h1>
                <p class="text-orange-50/90 text-sm md:text-base max-w-xl">
                    Acompanhe em tempo real quem precisa de apoio, pedidos de sangue, empresas proximas e pessoas oferecendo servicos.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="rounded-2xl bg-white/92 backdrop-blur p-4 border border-white/70 text-orange-950">
                    <p class="text-xs uppercase tracking-wider text-orange-700">Alertas urgentes</p>
                    <p class="text-2xl font-black mt-1 text-orange-900">12</p>
                    <p class="text-xs text-orange-700 mt-1">neste momento</p>
                </div>
                <div class="rounded-2xl bg-white/92 backdrop-blur p-4 border border-white/70 text-orange-950">
                    <p class="text-xs uppercase tracking-wider text-orange-700">Novos servicos</p>
                    <p class="text-2xl font-black mt-1 text-orange-900">7</p>
                    <p class="text-xs text-orange-700 mt-1">proximos de voce</p>
                </div>
                <div class="rounded-2xl bg-white/92 backdrop-blur p-4 border border-white/70 col-span-2 text-orange-950">
                    <p class="text-xs uppercase tracking-wider text-orange-700">Bem-vindo</p>
                    <p class="text-lg font-bold mt-1 text-orange-900">{{ session('fake_user_name', 'Usuario') }}</p>
                    <p class="text-xs text-orange-700 mt-1">Explore o feed e acesse qualquer area com um toque.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="flex flex-wrap gap-2">
        <button @click="tab='todos'" :class="tab === 'todos' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold transition-colors">Todos</button>
        <button @click="tab='necessitados'" :class="tab === 'necessitados' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold transition-colors">Necessitados</button>
        <button @click="tab='sangue'" :class="tab === 'sangue' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold transition-colors">Doacao de Sangue</button>
        <button @click="tab='empresas'" :class="tab === 'empresas' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold transition-colors">Empresas Proximas</button>
        <button @click="tab='servicos'" :class="tab === 'servicos' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold transition-colors">Prestadores de Servico</button>
    </section>

    <div class="grid lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 space-y-4">
            <article x-show="tab === 'todos' || tab === 'necessitados'" x-transition class="bg-white rounded-3xl border border-rose-100 p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-rose-600 uppercase">Necessitados</p>
                        <h3 class="text-lg font-bold text-gray-900 mt-1">Familia precisa de cesta basica e apoio financeiro</h3>
                        <p class="text-sm text-gray-600 mt-2">Bairro Cazenga, Luanda • Publicado ha 24 min</p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-lg bg-rose-50 text-rose-600">Urgente</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('needy.index') }}" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-bold hover:bg-rose-700 transition-colors">Ajudar agora</a>
                    <button class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">Partilhar</button>
                </div>
            </article>

            <article x-show="tab === 'todos' || tab === 'sangue'" x-transition class="bg-white rounded-3xl border border-red-100 p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-red-600 uppercase">Doacao de Sangue</p>
                        <h3 class="text-lg font-bold text-gray-900 mt-1">Hospital Josina Machel precisa de doadores O-</h3>
                        <p class="text-sm text-gray-600 mt-2">Maianga, Luanda • Publicado ha 10 min</p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-lg bg-red-50 text-red-600">Critico</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('blood.index') }}" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-bold hover:bg-red-700 transition-colors">Quero doar</a>
                    <button class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">Ver detalhes</button>
                </div>
            </article>

            <article x-show="tab === 'todos' || tab === 'empresas'" x-transition class="bg-white rounded-3xl border border-blue-100 p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-blue-600 uppercase">Empresas Proximas</p>
                        <h3 class="text-lg font-bold text-gray-900 mt-1">Farmacia Central abriu atendimento noturno</h3>
                        <p class="text-sm text-gray-600 mt-2">0.5 km de distancia • Publicado ha 40 min</p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-lg bg-blue-50 text-blue-600">Perto de voce</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('companies.index') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition-colors">Explorar empresas</a>
                    <button class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">Ver no mapa</button>
                </div>
            </article>

            <article x-show="tab === 'todos' || tab === 'servicos'" x-transition class="bg-white rounded-3xl border border-amber-100 p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-amber-600 uppercase">Prestadores de Servico</p>
                        <h3 class="text-lg font-bold text-gray-900 mt-1">Canalizador disponivel para atendimento em domicilio</h3>
                        <p class="text-sm text-gray-600 mt-2">Talatona, Luanda • Avaliacao 4.9 • Publicado ha 1h</p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-lg bg-amber-50 text-amber-700">Servico local</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('companies.index') }}" class="px-4 py-2 rounded-xl bg-amber-500 text-white text-sm font-bold hover:bg-amber-600 transition-colors">Contactar</a>
                    <button class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">Ver perfil</button>
                </div>
            </article>
        </section>

        <aside class="space-y-6">
            <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                <h3 class="text-sm font-bold text-gray-800 mb-4">Atalhos rapidos</h3>
                <div class="space-y-2">
                    <a href="{{ route('needy.index') }}" class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 text-sm font-semibold text-gray-700">
                        Necessitados <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('blood.index') }}" class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 text-sm font-semibold text-gray-700">
                        Doacao de Sangue <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('companies.index') }}" class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 text-sm font-semibold text-gray-700">
                        Empresas e Servicos <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('wallet.index') }}" class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 text-sm font-semibold text-gray-700">
                        Carteira Digital <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <div class="bg-gradient-to-br from-gray-900 to-gray-700 rounded-3xl p-6 text-white shadow-xl">
                <p class="text-xs uppercase tracking-wider text-gray-300">Destaque do dia</p>
                <h3 class="text-xl font-bold mt-1">Rede local ativa</h3>
                <p class="text-sm text-gray-300 mt-2">32 novos anuncios entre ajuda social, doacao e servicos nas ultimas 24h.</p>
            </div>
        </aside>
    </div>
</div>
@endsection
