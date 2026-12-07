@extends('layouts.hospital')

@section('title', 'Visão geral')

@section('content')
<section class="mb-7 overflow-hidden rounded-2xl bg-gradient-to-br from-red-700 to-red-900 p-5 text-white shadow-lg shadow-red-900/10 sm:p-7">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-100">Dashboard institucional</p>
            <h2 class="mt-2 text-2xl font-black sm:text-3xl">{{ $hospital->nome_oficial }}</h2>
            <p class="mt-2 text-sm text-red-100">{{ $hospital->provincia }} · {{ $hospital->municipio }}</p>
        </div>
        <span class="w-fit rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold">{{ $hospital->status ?? 'aprovado' }}</span>
    </div>
</section>

<section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumo do hospital">
    @foreach ([
        ['Especialistas', $hospital->specialists_count, 'bg-slate-900'],
        ['Emergências ativas', $activeEmergencies, 'bg-red-600'],
        ['Estoques críticos', $criticalStocks, 'bg-amber-600'],
        ['Consultas futuras', $upcomingAppointments, 'bg-slate-700'],
    ] as [$label, $value, $color])
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
                <span class="h-2.5 w-2.5 rounded-full {{ $color }}"></span>
            </div>
            <p class="mt-3 text-3xl font-black tracking-tight text-slate-900">{{ (int) $value }}</p>
        </article>
    @endforeach
</section>

<section class="mt-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-red-600">Ações rápidas</p>
            <h3 class="mt-1 text-lg font-black">Continuar a operação</h3>
        </div>
    </div>
    <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('hospital.emergencies.index') }}" class="group rounded-xl border border-red-100 bg-red-50 p-4 transition hover:border-red-200 hover:bg-red-100">
            <span class="text-lg font-black text-red-700">Emergências</span>
            <span class="mt-1 block text-sm text-red-700/80">Consultar pedidos ativos</span>
        </a>
        <a href="{{ route('hospital.blood-stocks.index') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50">
            <span class="text-lg font-black text-slate-900">Estoque</span>
            <span class="mt-1 block text-sm text-slate-500">Verificar disponibilidade</span>
        </a>
        <a href="{{ route('hospital.blood-groups') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50">
            <span class="text-lg font-black text-slate-900">Grupos</span>
            <span class="mt-1 block text-sm text-slate-500">Consultar doadores</span>
        </a>
        <a href="{{ route('hospital.appointments.index') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50">
            <span class="text-lg font-black text-slate-900">Agendamentos</span>
            <span class="mt-1 block text-sm text-slate-500">Acompanhar consultas</span>
        </a>
    </div>
</section>
@endsection
