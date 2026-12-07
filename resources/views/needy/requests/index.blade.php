@extends('layouts.app')
@section('title', 'Pedidos de ajuda')
@section('content')
<div class="mx-auto max-w-6xl space-y-8 px-4 py-6 sm:px-6">
    <header class="flex flex-col gap-4 rounded-3xl bg-gradient-to-r from-red-700 to-rose-600 p-6 text-white sm:flex-row sm:items-end sm:justify-between sm:p-8">
        <div><p class="text-xs font-bold uppercase tracking-[.18em] text-white/75">Facilita Vida · Solidariedade</p><h1 class="mt-2 text-3xl font-black">Pedidos de ajuda</h1><p class="mt-2 text-sm text-white/90">Pessoas da comunidade que precisam de apoio.</p></div>
        @if(auth()->user()->canCreateHelpRequests())<a href="{{ route('needy.requests.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-5 text-sm font-black text-red-700">Publicar pedido</a>@endif
    </header>
    @if(session('status'))<p class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>@endif
    @if(auth()->user()->canCreateHelpRequests())
        <section class="space-y-3"><h2 class="text-xl font-black text-slate-900">Os meus pedidos</h2>
            @forelse($ownRequests as $item)<a href="{{ route('needy.requests.show', $item) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"><span><strong class="block">{{ $item->title }}</strong><small class="text-slate-500">{{ $item->category }} · {{ $item->created_at->diffForHumans() }}</small></span><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold">{{ $item->status }}</span></a>@empty<p class="rounded-xl border border-dashed p-5 text-sm text-slate-500">Ainda não publicaste pedidos de ajuda.</p>@endforelse
        </section>
    @endif
    <section class="space-y-4"><h2 class="text-xl font-black text-slate-900">Necessidades ativas</h2>
        @forelse($requests as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-wide text-red-600">{{ $item->category }}</p><h3 class="mt-1 text-xl font-black text-slate-950">{{ $item->title }}</h3></div><span class="rounded-full {{ $item->urgency === 'urgente' ? 'bg-red-100 text-red-800' : ($item->urgency === 'alta' ? 'bg-orange-100 text-orange-800' : 'bg-slate-100 text-slate-700') }} px-3 py-1 text-xs font-bold">{{ strtoupper($item->urgency) }}</span></div><p class="mt-3 text-sm text-slate-600">{{ $item->municipio }}, {{ $item->provincia }} · {{ $item->created_at->diffForHumans() }}</p><p class="mt-2 text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($item->description, 220) }}</p><p class="mt-3 text-xs text-slate-400">{{ $item->responses_count }} manifestação(ões) de interesse</p><a href="{{ route('needy.requests.show', $item) }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700">Ver pedido</a></article>
        @empty<div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"><h3 class="font-black">Não há pedidos ativos</h3><p class="mt-1 text-sm text-slate-500">Quando alguém publicar uma necessidade, ela aparecerá aqui.</p></div>@endforelse
        {{ $requests->links() }}
    </section>
</div>
@endsection
