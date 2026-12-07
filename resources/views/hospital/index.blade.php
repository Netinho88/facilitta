@extends('layouts.public')

@section('title', 'Encontrar hospitais')

@section('content')
<div class="min-h-screen bg-slate-50">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ auth()->check() ? route('facilita-vida.index') : route('welcome') }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-700 transition hover:text-red-700">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                {{ auth()->check() ? 'Voltar ao Facilita Vida' : 'Facilita' }}
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-red-100 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700">
                <i data-lucide="heart-pulse" class="h-4 w-4"></i>Facilita Vida
            </span>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-7 px-4 py-7 sm:px-6 lg:px-8 lg:py-10">
        <section class="overflow-hidden rounded-3xl bg-slate-950 px-5 py-8 text-white shadow-sm sm:px-8 sm:py-10">
            <p class="text-xs font-bold uppercase tracking-[0.22em] text-red-300">Hospitais</p>
            <div class="mt-3 grid gap-6 lg:grid-cols-[1fr_auto] lg:items-end">
                <div>
                    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Encontre um hospital</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">Pesquise hospitais aprovados e consulte as informações públicas de atendimento e especialidades.</p>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                    <i data-lucide="building-2" class="h-5 w-5 text-red-300"></i>
                    <div>
                        <p class="text-xl font-black">{{ $hospitals->total() }}</p>
                        <p class="text-xs text-slate-300">{{ $hospitals->total() === 1 ? 'hospital encontrado' : 'hospitais encontrados' }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" aria-label="Pesquisar e filtrar hospitais">
            <form method="GET" action="{{ route('hospitals.index') }}" class="space-y-4">
                <div>
                    <label for="hospital-search" class="mb-2 block text-sm font-bold text-slate-800">Pesquisar hospital ou especialidade</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <div class="relative min-w-0 flex-1">
                            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input id="hospital-search" name="q" type="search" value="{{ $filters['search'] }}" placeholder="Nome do hospital ou serviço" class="w-full rounded-xl border-slate-200 py-3 pl-10 pr-3 text-sm focus:border-red-500 focus:ring-red-500">
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                            <i data-lucide="search" class="h-4 w-4"></i>Pesquisar
                        </button>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="hospital-province" class="mb-1.5 block text-xs font-bold text-slate-600">Província</label>
                        <select id="hospital-province" name="provincia" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:ring-red-500">
                            <option value="">Todas</option>
                            @foreach ($provinces as $option)
                                <option value="{{ $option }}" @selected($filters['province'] === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hospital-municipality" class="mb-1.5 block text-xs font-bold text-slate-600">Município</label>
                        <select id="hospital-municipality" name="municipio" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:ring-red-500">
                            <option value="">Todos</option>
                            @foreach ($municipalities as $option)
                                <option value="{{ $option }}" @selected($filters['municipality'] === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hospital-type" class="mb-1.5 block text-xs font-bold text-slate-600">Tipo</label>
                        <select id="hospital-type" name="tipo" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:ring-red-500">
                            <option value="">Todos</option>
                            @foreach ($types as $option)
                                <option value="{{ $option }}" @selected($filters['type'] === $option)>{{ ['publico' => 'Público', 'privado' => 'Privado', 'clinica' => 'Clínica', 'banco_sangue' => 'Banco de sangue'][$option] ?? ucfirst($option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hospital-specialty" class="mb-1.5 block text-xs font-bold text-slate-600">Especialidade</label>
                        <select id="hospital-specialty" name="especialidade" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:ring-red-500">
                            <option value="">Todas</option>
                            @foreach ($specialties as $option)
                                <option value="{{ $option }}" @selected($filters['specialty'] === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <p class="text-xs text-slate-500">A lista apresenta hospitais com cadastro aprovado.</p>
                    @if ($hasFilters)
                        <a href="{{ route('hospitals.index') }}" class="text-sm font-bold text-red-700 hover:text-red-800">Limpar pesquisa e filtros</a>
                    @endif
                </div>
            </form>
        </section>

        <section aria-labelledby="hospital-results-heading">
            <div class="mb-4 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-600">Descoberta</p>
                    <h2 id="hospital-results-heading" class="mt-1 text-2xl font-black tracking-tight text-slate-900">Hospitais</h2>
                </div>
                <p class="text-sm text-slate-500">{{ $hospitals->firstItem() ?? 0 }}–{{ $hospitals->lastItem() ?? 0 }} de {{ $hospitals->total() }}</p>
            </div>

            @if ($hospitals->count())
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($hospitals as $hospital)
                        <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-md">
                            <div class="flex items-start gap-4 p-5">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    @if ($hospital->logotipo)
                                        <img src="{{ asset('storage/'.$hospital->logotipo) }}" alt="Logotipo de {{ $hospital->nome_oficial }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                    @else
                                        <i data-lucide="building-2" class="h-6 w-6 text-red-600"></i>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="mt-2 break-words text-lg font-black leading-snug text-slate-900">{{ $hospital->nome_oficial }}</h3>
                                    <p class="mt-1 text-sm font-semibold text-slate-500">{{ ['publico' => 'Público', 'privado' => 'Privado', 'clinica' => 'Clínica', 'banco_sangue' => 'Banco de sangue'][$hospital->tipo] ?? ucfirst($hospital->tipo) }}</p>
                                </div>
                            </div>

                            <div class="flex-1 space-y-3 px-5 pb-5">
                                <p class="flex items-start gap-2 text-sm text-slate-600">
                                    <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-red-600"></i>
                                    <span>{{ $hospital->municipio }}, {{ $hospital->provincia }}</span>
                                </p>
                                @if ($hospital->active_blood_requests_count > 0)
                                    <p class="inline-flex items-center gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-700">
                                        <i data-lucide="droplet" class="h-4 w-4"></i>
                                        {{ $hospital->active_blood_requests_count }} {{ $hospital->active_blood_requests_count === 1 ? 'necessidade de sangue ativa' : 'necessidades de sangue ativas' }}
                                    </p>
                                @endif
                                @if ($hospital->specialists->isNotEmpty())
                                    <div>
                                        <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">Especialidades disponíveis</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($hospital->specialists->pluck('especialidade')->unique()->take(3) as $specialty)
                                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $specialty }}</span>
                                            @endforeach
                                            @if ($hospital->specialists->pluck('especialidade')->unique()->count() > 3)
                                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">+{{ $hospital->specialists->pluck('especialidade')->unique()->count() - 3 }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <p class="text-xs text-slate-400">Especialidades não informadas.</p>
                                @endif
                            </div>

                            <div class="border-t border-slate-100 p-4">
                                <a href="{{ route('hospital.public', $hospital->id) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                                    Ver hospital<i data-lucide="arrow-right" class="h-4 w-4"></i>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($hospitals->hasPages())
                    <div class="mt-6">{{ $hospitals->links() }}</div>
                @endif
            @else
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <i data-lucide="{{ $hasFilters ? 'search-x' : 'building-2' }}" class="h-7 w-7"></i>
                    </span>
                    @if ($hasFilters)
                        <h3 class="mt-4 text-lg font-black text-slate-900">Nenhum hospital encontrado</h3>
                        @if ($emptyState === 'search')
                            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">Não encontrámos hospitais com esse nome ou especialidade. Experimente outros termos.</p>
                        @elseif ($emptyState === 'filters')
                            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">Nenhum hospital corresponde aos filtros selecionados. Experimente outras opções.</p>
                        @else
                            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">Não encontrámos hospitais para essa pesquisa e combinação de filtros. Altere os termos ou as opções selecionadas.</p>
                        @endif
                        <a href="{{ route('hospitals.index') }}" class="mt-5 inline-flex rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Limpar filtros</a>
                    @else
                        <h3 class="mt-4 text-lg font-black text-slate-900">Ainda não há hospitais disponíveis</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">Hospitais aprovados aparecerão aqui quando estiverem disponíveis.</p>
                    @endif
                </div>
            @endif
        </section>
    </main>
</div>
@endsection
