@extends('layouts.app')

@section('title', 'Pedidos de sangue')

@section('content')
<div class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6">
    <header class="flex flex-col gap-4 rounded-3xl bg-slate-950 p-6 text-white sm:flex-row sm:items-end sm:justify-between sm:p-8">
        <div><p class="text-xs font-bold uppercase tracking-[.18em] text-red-300">Facilita Vida</p><h1 class="mt-2 text-3xl font-black">Pedidos de sangue ativos</h1><p class="mt-2 text-sm text-slate-300">Necessidades de hospitais aprovados e pedidos da comunidade.</p></div>
        @if (in_array(auth()->user()->type, ['user', 'needy'], true))
            <a href="{{ route('blood.requests.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700"><i data-lucide="plus" class="h-4 w-4"></i>Preciso de sangue</a>
        @endif
    </header>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($requests as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-red-600">{{ $item->hospital ? $item->hospital->nome_oficial : 'Pedido de sangue da comunidade' }}</p><h2 class="mt-1 text-2xl font-black text-slate-950">{{ $item->blood_type }}</h2></div>
                    <span class="rounded-full {{ $item->urgencia === 'emergencia' ? 'bg-red-100 text-red-800' : ($item->urgencia === 'urgente' ? 'bg-orange-100 text-orange-800' : 'bg-slate-100 text-slate-700') }} px-3 py-1 text-xs font-bold">{{ $item->urgencia === 'urgente' ? 'ALTA' : strtoupper($item->urgencia) }}</span>
                </div>
                <p class="mt-3 text-sm text-slate-600">{{ $item->quantidade }} {{ $item->quantidade === 1 ? 'bolsa necessária' : 'bolsas necessárias' }} · {{ $item->municipio ?: $item->hospital?->municipio }}, {{ $item->provincia ?: $item->hospital?->provincia }}</p>
                <p class="mt-2 text-xs text-slate-400">{{ $item->responses_count }} pessoa(s) manifestaram interesse · {{ $item->created_at->diffForHumans() }}</p>
                <a href="{{ route('blood.requests.show', $item) }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700">Ver emergência</a>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center md:col-span-2"><h2 class="font-black text-slate-900">Não há pedidos ativos</h2><p class="mt-1 text-sm text-slate-500">Quando houver uma necessidade, ela aparecerá aqui.</p></div>
        @endforelse
    </div>
    {{ $requests->links() }}
</div>
@endsection
