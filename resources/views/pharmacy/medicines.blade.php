@extends('layouts.app')
@section('title', 'Comparar medicamentos')
@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8">
    <section class="rounded-3xl bg-gradient-to-br from-emerald-700 to-teal-900 p-7 text-white"><p class="text-xs font-bold uppercase tracking-widest text-emerald-100">Farmácias aprovadas</p><h1 class="mt-2 text-3xl font-black">Pesquisar e comparar medicamentos</h1><p class="mt-2 text-sm text-emerald-100">Consulte preços e stock disponível por farmácia. A disponibilidade considera lotes dentro da validade.</p>
        <form method="GET" class="mt-5 flex gap-2"><input name="q" value="{{ $search }}" placeholder="Nome ou princípio ativo" class="min-w-0 flex-1 rounded-xl border-0 px-4 py-3 text-slate-900"><button class="rounded-xl bg-white px-5 py-3 font-bold text-emerald-800">Pesquisar</button></form>
    </section>
    <div class="space-y-4">
        @forelse ($medicines as $medicine)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-black">{{ $medicine->name }}</h2><p class="text-sm text-slate-600">{{ $medicine->active_ingredient }} · {{ $medicine->strength }} · {{ $medicine->dosage_form }} · {{ $medicine->presentation }}</p></div><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold">{{ $medicine->offers->count() }} farmácia(s)</span></div>
                <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($medicine->offers->sortBy('price') as $offer)
                        @php($units = $offer->batches->sum('quantity_available'))
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                            <p class="font-bold">{{ $offer->pharmacy->company->company_name ?? 'Farmácia' }}</p>
                            <p class="text-xs text-slate-500">{{ $offer->pharmacy->company->municipality ?? '' }}, {{ $offer->pharmacy->company->province ?? '' }}</p>
                            <div class="mt-3 flex items-end justify-between gap-3"><span class="text-xl font-black text-emerald-800">{{ number_format((float) $offer->price, 2, ',', '.') }} Kz</span><span class="text-sm font-semibold">Stock: {{ $units }}</span></div>
                            @if ($offer->pharmacy->company->owner)
                                <a href="{{ route('profile.public', $offer->pharmacy->company->owner) }}" class="mt-3 inline-flex text-sm font-semibold text-emerald-800 underline">Ver perfil público da farmácia</a>
                            @endif
                            @auth
                                @if ($units > 0 && $offer->pharmacy->company->owner)
                                    <form method="POST" action="{{ route('pharmacy-cart.add', $offer) }}" class="mt-3 flex items-center gap-2" onsubmit="event.preventDefault(); addToCart(null, this.querySelector('button'), this); return false;">
                                        @csrf
                                        <label class="sr-only" for="medicine-quantity-{{ $offer->id }}">Quantidade</label>
                                        <input id="medicine-quantity-{{ $offer->id }}" type="number" name="quantity" min="1" max="2147483647" value="1" required class="w-20 rounded-lg border-slate-300 text-sm">
                                        <button type="submit" class="rounded-lg bg-emerald-800 px-3 py-2 text-sm font-bold text-white">Adicionar ao carrinho</button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="mt-3 inline-flex text-sm font-semibold text-emerald-800 underline">Entre para adicionar ao carrinho</a>
                            @endauth
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed p-10 text-center text-slate-500">Não há ofertas disponíveis para esta pesquisa.</div>
        @endforelse
    </div>
    {{ $medicines->links() }}
</div>
@endsection
