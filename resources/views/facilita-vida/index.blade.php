@extends('layouts.app')

@section('title', 'Facilita Vida')

@section('content')
@php
    $user = auth()->user();
    $isHospital = method_exists($user, 'isHospital') ? $user?->isHospital() : false;
    $bloodGroup = $user?->blood_type;
@endphp

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <section class="overflow-hidden rounded-3xl border border-red-100 bg-white shadow-sm">
        <div class="grid gap-6 p-5 md:p-8 xl:grid-cols-[1.4fr_0.6fr]">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full border border-red-100 bg-red-50 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.2em] text-red-700">
                    <i data-lucide="heart-pulse" class="h-3.5 w-3.5"></i>
                    Facilita Vida
                </span>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 md:text-4xl">
                        Cuida da tua saúde. Encontra ajuda. Faz a diferença.
                    </h1>
                    <p class="mt-3 max-w-2xl text-sm text-slate-600 md:text-base">
                        Acesso rápido a serviços de saúde, apoio de sangue, hospitais, farmácias e solidariedade para a tua comunidade.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('blood.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                        <i data-lucide="droplet" class="h-4 w-4"></i>
                        Procurar sangue
                    </a>
                    @if ($isHospital)
                    <a href="{{ route('hospital.dashboard') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="stethoscope" class="h-4 w-4"></i>
                        Área hospitalar
                    </a>
                    @else
                    <a href="{{ route('hospitals.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="building-2" class="h-4 w-4"></i>
                        Hospitais
                    </a>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Resumo</p>
                <div class="mt-4 space-y-3">
                    <div class="rounded-xl border border-red-100 bg-white p-3">
                        <p class="text-xs text-slate-500">Grupo sanguíneo</p>
                        <p class="mt-1 text-2xl font-black text-slate-900">{{ $bloodGroup ?? 'Sem registo' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <p class="text-xs text-slate-500">Perfil</p>
                        <p class="mt-1 text-base font-bold text-slate-900">{{ $user?->name ?? 'Utilizador' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('blood.index') }}" class="group rounded-2xl border border-red-100 bg-red-50 p-4 text-left transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-red-600 shadow-sm">
                <i data-lucide="droplet" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Sangue</p>
            <p class="mt-1 text-xs text-slate-600">Doar ou procurar</p>
        </a>

        @if ($isHospital)
        <a href="{{ route('hospital.dashboard') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="building-2" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Hospitais</p>
            <p class="mt-1 text-xs text-slate-600">Apoio institucional</p>
        </a>
        @else
        <a href="{{ route('hospitals.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm"><i data-lucide="building-2" class="h-5 w-5"></i></span>
            <p class="mt-4 text-base font-bold text-slate-900">Hospitais</p>
            <p class="mt-1 text-xs text-slate-600">Pesquisar hospitais e serviços</p>
        </a>
        @endif

        <a href="{{ route('companies.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="pill" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Farmácias</p>
            <p class="mt-1 text-xs text-slate-600">Medicamentos e serviços</p>
        </a>

        <a href="{{ route('facilita-vida.become-donor') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="hand-heart" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Doar</p>
            <p class="mt-1 text-xs text-slate-600">Ser dador</p>
        </a>

        <a href="{{ route('needy.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="heart" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Ajuda</p>
            <p class="mt-1 text-xs text-slate-600">Solidariedade</p>
        </a>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <div class="space-y-6">
            <section class="rounded-3xl border border-red-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-red-600">Sangue</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Apoio de emergência</h2>
                    </div>
                    <a href="{{ route('facilita-vida.ranking') }}" class="text-sm font-bold text-red-600 transition hover:text-red-700">Ranking</a>
                </div>

                <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Disponibilidade imediata</p>
                            <p class="mt-1 text-2xl font-black text-slate-900">{{ $bloodGroup ?? 'A definir' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('blood.index') }}" class="rounded-xl bg-red-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-red-700">Ver necessidades</a>
                            <a href="{{ route('facilita-vida.become-donor') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Ser dador</a>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Hospitais</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Cuidados e acompanhamento</h2>
                    </div>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @if ($isHospital)
                    <a href="{{ route('hospital.dashboard') }}" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-red-600 shadow-sm">
                                <i data-lucide="building-2" class="h-4 w-4"></i>
                            </span>
                            <div>
                                <p class="font-bold text-slate-900">Área hospitalar</p>
                                <p class="text-xs text-slate-500">Acesso institucional</p>
                            </div>
                        </div>
                    </a>
                    @else
                    <a href="{{ route('hospitals.index') }}" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-red-600 shadow-sm"><i data-lucide="building-2" class="h-4 w-4"></i></span>
                            <div>
                                <p class="font-bold text-slate-900">Encontrar hospitais</p>
                                <p class="text-xs text-slate-500">Ver lista e perfis públicos</p>
                            </div>
                        </div>
                    </a>
                    @endif

                    <a href="{{ route('facilita-vida.ranking') }}" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm">
                                <i data-lucide="trophy" class="h-4 w-4"></i>
                            </span>
                            <div>
                                <p class="font-bold text-slate-900">Ranking</p>
                                <p class="text-xs text-slate-500">Impacto provincial</p>
                            </div>
                        </div>
                    </a>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Solidariedade</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Apoio comunitário</h2>
                    </div>
                    <a href="{{ route('needy.index') }}" class="text-sm font-bold text-red-600 transition hover:text-red-700">Ver todos</a>
                </div>

                <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600">
                    Consulta os pedidos de ajuda e as necessidades disponíveis na comunidade para apoiar quem precisa.
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Saúde</p>
                    <h2 class="mt-2 text-xl font-black text-slate-900">Ações rápidas</h2>
                </div>
                <div class="mt-4 space-y-3">
                    <a href="{{ route('facilita-vida.become-donor') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                        <span class="font-semibold text-slate-900">Ser dador</span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-500"></i>
                    </a>
                    <a href="{{ route('blood.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                        <span class="font-semibold text-slate-900">Doação de sangue</span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-500"></i>
                    </a>
                    <a href="{{ route('needy.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                        <span class="font-semibold text-slate-900">Necessidades</span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-500"></i>
                    </a>
                </div>
            </section>

            <section class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">Missão</p>
                <h3 class="mt-2 text-xl font-black">Conectar cuidado e comunidade</h3>
                <p class="mt-2 text-sm text-slate-300">
                    Ferramentas de saúde, apoio e solidariedade num único ponto de acesso claro e humano.
                </p>
            </section>
        </aside>
    </div>
</div>
@endsection
