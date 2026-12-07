@extends('layouts.hospital')

@section('title', 'Estoque de sangue')

@section('content')
<section class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-600">Gestão de disponibilidade</p>
        <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">Estoque de sangue</h2>
        <p class="mt-1 text-sm text-slate-500">Atualize os valores e estados já fornecidos pelo sistema.</p>
    </div>
    <span class="w-fit rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-600">{{ count($types) }} grupos</span>
</section>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($types as $type)
        @php $stock = $stocks->get($type); @endphp
        <form method="POST" action="{{ route('hospital.blood-stocks.upsert') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-slate-300">
            @csrf
            <input type="hidden" name="blood_type" value="{{ $type }}">
            <div class="flex items-center justify-between gap-3">
                <p class="font-black text-slate-900">{{ $type }}</p>
                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ($stock->status ?? '') === 'critico' ? 'bg-red-50 text-red-700' : (($stock->status ?? '') === 'baixo' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }}">
                    {{ strtoupper($stock->status ?? 'normal') }}
                </span>
            </div>
            <label class="mt-4 block text-xs font-bold uppercase tracking-wide text-slate-500" for="quantidade-{{ $type }}">Quantidade</label>
            <input id="quantidade-{{ $type }}" type="number" min="0" name="quantidade" value="{{ $stock->quantidade ?? 0 }}" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
            <select name="status_manual" class="mt-3 w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
                <option value="">Status automático</option>
                <option value="normal" @selected(($stock->status ?? '') === 'normal')>Normal</option>
                <option value="baixo" @selected(($stock->status ?? '') === 'baixo')>Baixo</option>
                <option value="critico" @selected(($stock->status ?? '') === 'critico')>Crítico</option>
            </select>
            <button type="submit" class="mt-4 w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700">Salvar</button>
        </form>
    @endforeach
</div>
@endsection
