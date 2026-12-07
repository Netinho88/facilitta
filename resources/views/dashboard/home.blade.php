@extends('layouts.app')

@section('title', 'Dashboard')
@section('requires_location', '1')

@section('content')
@php
    $authUser = auth()->user();
    $bloodGroup = $authUser?->blood_type;
    $isDonor = (bool) ($authUser?->is_donor ?? false);
    $needsCount = ($needyUsers ?? collect())->count();
    $productsCount = ($companyProducts ?? collect())->count();
    $recentCount = ($recentUsers ?? collect())->count();
@endphp

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <section class="overflow-hidden rounded-3xl border border-red-100 bg-white shadow-sm">
        <div class="grid gap-6 p-5 md:p-8 xl:grid-cols-[1.4fr_0.6fr]">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full border border-red-100 bg-red-50 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.2em] text-red-700">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                    Facilita
                </span>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 md:text-4xl">
                        Olá, {{ $authUser?->name ?? 'Utilizador' }} 👋
                    </h1>
                    <p class="mt-2 max-w-xl text-sm text-slate-600 md:text-base">
                        Como podemos facilitar a tua vida hoje?
                    </p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-1">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Necessidades</p>
                    <p class="mt-2 text-2xl font-black text-slate-900">{{ $needsCount }}</p>
                    <p class="text-xs text-slate-500">Ações ativas</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Produtos</p>
                    <p class="mt-2 text-2xl font-black text-slate-900">{{ $productsCount }}</p>
                    <p class="text-xs text-slate-500">Disponíveis</p>
                </div>
                <div class="rounded-2xl border border-red-100 bg-red-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-red-600">Comunidade</p>
                    <p class="mt-2 text-2xl font-black text-red-700">{{ $recentCount }}</p>
                    <p class="text-xs text-red-600">Registos recentes</p>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('needy.index') }}" class="group rounded-2xl border border-red-100 bg-red-50 p-4 text-left transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-red-600 shadow-sm">
                <i data-lucide="heart" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Precisam de ajuda</p>
            <p class="mt-1 text-xs text-slate-600">Apoios e solidariedade</p>
        </a>

        <a href="{{ route('blood.index') }}" class="group rounded-2xl border border-red-100 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600 shadow-sm">
                <i data-lucide="droplet" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Sangue</p>
            <p class="mt-1 text-xs text-slate-600">Doar ou procurar</p>
        </a>

        <a href="{{ route('companies.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="store" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Farmácias</p>
            <p class="mt-1 text-xs text-slate-600">Serviços e medicamentos</p>
        </a>

        <a href="{{ route('facilita-vida.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="heart-pulse" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Saúde</p>
            <p class="mt-1 text-xs text-slate-600">Facilita Vida</p>
        </a>

        <a href="{{ route('profile.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="user-round" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Perfil</p>
            <p class="mt-1 text-xs text-slate-600">Configurar dados</p>
        </a>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <div class="space-y-6">
            <section class="rounded-3xl border border-red-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-red-600">Sangue</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Resumo do teu perfil</h2>
                    </div>
                    <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700">
                        {{ $bloodGroup ?? 'Sem grupo' }}
                    </span>
                </div>

                @if ($bloodGroup)
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm text-slate-500">Grupo sanguíneo</p>
                                <p class="text-2xl font-black text-slate-900">{{ $bloodGroup }}</p>
                            </div>
                            <span class="rounded-full {{ $isDonor ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} px-2.5 py-1 text-xs font-bold">
                                {{ $isDonor ? 'Disponível para doar' : 'Perfil de doação por configurar' }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('blood.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                            <i data-lucide="droplet" class="h-4 w-4"></i>
                            Ver sangue
                        </a>
                        @if (!$isDonor)
                            <a href="{{ route('facilita-vida.become-donor') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                                Tornar-me dador
                            </a>
                        @endif
                    </div>
                @else
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600">
                        Ainda não configuraste o teu perfil de saúde e doação.
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('profile.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                            <i data-lucide="user-round" class="h-4 w-4"></i>
                            Configurar perfil
                        </a>
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Saúde</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Acesso rápido</h2>
                    </div>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('facilita-vida.index') }}" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-red-600 shadow-sm">
                                <i data-lucide="heart-pulse" class="h-4 w-4"></i>
                            </span>
                            <div>
                                <p class="font-bold text-slate-900">Facilita Vida</p>
                                <p class="text-xs text-slate-500">Saúde e apoio</p>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('profile.index') }}" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm">
                                <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                            </span>
                            <div>
                                <p class="font-bold text-slate-900">Perfil de saúde</p>
                                <p class="text-xs text-slate-500">Atualizar informações</p>
                            </div>
                        </div>
                    </a>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Solidariedade</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Necessidades em destaque</h2>
                    </div>
                    <a href="{{ route('needy.index') }}" class="text-sm font-bold text-red-600 transition hover:text-red-700">Ver tudo</a>
                </div>

                @if ($needyUsers->isNotEmpty())
                    <div class="mt-4 space-y-3">
                        @foreach ($needyUsers->take(3) as $needy)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $needy->name ?? 'Pedido de apoio' }}</p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ $needy->description ? \Illuminate\Support\Str::limit($needy->description, 90) : 'Pedido em curso.' }}
                                        </p>
                                    </div>
                                    <span class="rounded-full bg-red-50 px-2 py-1 text-[10px] font-bold uppercase tracking-[0.15em] text-red-700">Urgente</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600">
                        Ainda não há necessidades públicas para mostrar.
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Atividade</p>
                        <h2 class="mt-2 text-xl font-black text-slate-900">Recente</h2>
                    </div>
                </div>

                @if ($recentUsers->isNotEmpty())
                    <div class="mt-4 space-y-3">
                        @foreach ($recentUsers->take(4) as $user)
                            <a href="{{ route('profile.public', $user) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ ucfirst($user->type ?? 'user') }}</p>
                                </div>
                                <span class="rounded-full bg-white px-2 py-1 text-[10px] font-bold uppercase tracking-[0.15em] text-slate-600">Ver</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600">
                        Ainda não há atividade recente para mostrar.
                    </div>
                @endif
            </section>

            <section class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">Destaque</p>
                <h3 class="mt-2 text-xl font-black">Rede local ativa</h3>
                <p class="mt-2 text-sm text-slate-300">
                    {{ $needsCount + $productsCount }} itens públicos estão disponíveis na comunidade neste momento.
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('companies.index') }}" class="rounded-xl bg-white px-3 py-2 text-xs font-bold text-slate-900">Explorar</a>
                    <a href="{{ route('needy.index') }}" class="rounded-xl border border-slate-700 px-3 py-2 text-xs font-bold text-white">Ajudar</a>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection

