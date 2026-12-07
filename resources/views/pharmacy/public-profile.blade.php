@extends('layouts.app')

@section('title', $company->company_name)

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8">
    <section class="overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="bg-gradient-to-r from-emerald-800 to-teal-700 px-6 py-8 text-white sm:px-8">
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-100">Farmácia aprovada</p>
            <div class="mt-3 flex flex-col gap-5 sm:flex-row sm:items-center">
                @if ($company->logo)
                    <img src="{{ $company->logo }}" alt="{{ $company->company_name }}" class="h-20 w-20 rounded-2xl border border-white/30 object-cover">
                @endif
                <div>
                    <h1 class="text-3xl font-black">{{ $company->company_name }}</h1>
                    @if ($pharmacy->legal_name && $pharmacy->legal_name !== $company->company_name)
                        <p class="mt-1 text-sm text-emerald-100">{{ $pharmacy->legal_name }}</p>
                    @endif
                    <p class="mt-2 text-sm text-emerald-100">{{ $company->address ?: '' }}{{ $pharmacy->neighborhood ? ' · '.$pharmacy->neighborhood : '' }}{{ $company->municipality ? ' · '.$company->municipality : '' }}{{ $company->province ? ' · '.$company->province : '' }}</p>
                </div>
            </div>
        </div>
        <div class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Sobre a farmácia</p><p class="mt-2 whitespace-pre-line text-sm text-slate-700 dark:text-slate-200">{{ $company->description ?: 'Farmácia aprovada no ecossistema Facilita.' }}</p></div>
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Telefone</p><p class="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $company->business_phone ?: 'Não informado' }}</p></div>
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Horário</p><p class="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $company->opening_time ?: '—' }} – {{ $company->closing_time ?: '—' }}</p></div>
            @if ($company->business_email)
                <div class="sm:col-span-2"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Email</p><a href="mailto:{{ $company->business_email }}" class="mt-2 inline-block text-sm font-semibold text-emerald-700 hover:underline">{{ $company->business_email }}</a></div>
            @endif
        </div>
    </section>

    @if ($companyProducts->isNotEmpty())
        <section class="space-y-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Produtos da farmácia</p>
                <h2 class="mt-1 text-2xl font-black text-slate-900 dark:text-white">Medicamentos à venda</h2>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($companyProducts as $product)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="mb-4 h-40 w-full rounded-xl object-cover">
                        @endif
                        <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ $product->name }}</h3>
                        @if ($product->description)
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $product->description }}</p>
                        @endif
                        <p class="mt-3 text-2xl font-black text-emerald-800">{{ number_format((float) $product->price, 2, ',', '.') }} Kz</p>
                        <p class="mt-1 text-sm text-slate-500">{{ (int) $product->stock > 0 ? 'Stock disponível: '.$product->stock : 'Sem stock disponível' }}</p>
                        @if ((int) $product->stock > 0)
                            @auth
                                <form method="POST" action="{{ route('cart.add', $product) }}" class="mt-4 flex items-center gap-3" onsubmit="event.preventDefault(); addToCart({{ $product->id }}, this.querySelector('button'), this); return false;">
                                    @csrf
                                    <label class="sr-only" for="company-product-quantity-{{ $product->id }}">Quantidade</label>
                                    <input id="company-product-quantity-{{ $product->id }}" type="number" name="quantity" min="1" max="{{ $product->stock }}" value="1" required class="w-20 rounded-lg border-slate-300 text-sm">
                                    <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Adicionar ao carrinho</button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-emerald-800 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Entre para adicionar ao carrinho</a>
                            @endauth
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Catálogo</p><h2 class="mt-1 text-2xl font-black text-slate-900 dark:text-white">Medicamentos disponíveis</h2><p class="mt-1 text-sm text-slate-500">A disponibilidade considera apenas lotes com stock e dentro da validade.</p></div>
            <form method="GET" class="flex gap-2"><input name="q" value="{{ $search }}" placeholder="Pesquisar medicamento" class="min-w-0 rounded-xl border-slate-300"><button class="rounded-xl bg-emerald-800 px-4 py-2 font-bold text-white">Pesquisar</button></form>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($offers as $offer)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">{{ $offer->medicine->catalog_code }}</p>
                    <h3 class="mt-1 text-lg font-black text-slate-900 dark:text-white">{{ $offer->medicine->name }}</h3>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $offer->medicine->active_ingredient }}{{ $offer->medicine->strength ? ' · '.$offer->medicine->strength : '' }}{{ $offer->medicine->dosage_form ? ' · '.$offer->medicine->dosage_form : '' }}</p>
                    <p class="mt-4 text-2xl font-black text-emerald-800">{{ number_format((float) $offer->price, 2, ',', '.') }} Kz</p>
                    <p class="mt-1 text-sm text-slate-500">Stock válido: {{ $offer->batches->sum('quantity_available') }}</p>
                    @if ($offer->medicine->presentation)<p class="mt-2 text-xs text-slate-500">{{ $offer->medicine->presentation }}</p>@endif
                    @auth
                        <form method="POST" action="{{ route('pharmacy-cart.add', $offer) }}" class="mt-4 flex items-center gap-3" onsubmit="event.preventDefault(); addToCart(null, this.querySelector('button'), this); return false;">
                            @csrf
                            <label class="sr-only" for="pharmacy-quantity-{{ $offer->id }}">Quantidade</label>
                            <input id="pharmacy-quantity-{{ $offer->id }}" type="number" name="quantity" min="1" max="2147483647" value="1" required class="w-20 rounded-lg border-slate-300 text-sm">
                            <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Adicionar ao carrinho</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-emerald-800 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Entre para adicionar ao carrinho</a>
                    @endauth
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500 dark:border-slate-700 dark:bg-slate-900 sm:col-span-2 xl:col-span-3">{{ $search ? 'Não foram encontrados medicamentos disponíveis para esta pesquisa.' : 'Esta farmácia ainda não publicou medicamentos com stock válido.' }}</div>
            @endforelse
        </div>
        {{ $offers->links() }}
        <a href="{{ route('medicines.index') }}" class="inline-flex rounded-xl border border-emerald-800 px-4 py-2 text-sm font-bold text-emerald-800 hover:bg-emerald-50">Comparar com outras farmácias</a>
    </section>
</div>
@endsection
