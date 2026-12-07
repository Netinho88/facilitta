@extends('layouts.app')

@section('title', 'Minhas Compras')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Minhas Compras</h1>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Acompanhe seus pedidos e status.</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase tracking-widest text-gray-400 dark:text-slate-500">Total</p>
                <p class="text-2xl font-black text-brand">{{ $orders->total() }}</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Gasto: AOA {{ number_format($totalSpent, 2, ',', '.') }}</p>
            </div>
        </div>
    </section>

    <section class="grid gap-4">
        @forelse ($orders as $order)
            <article class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-widest">Pedido #{{ $order->id }}</p>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-1">
                            {{ $order->company?->company_name ?? 'Empresa' }}
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">
                            Metodo: {{ $order->payment_method ?? 'Express' }} • Status: {{ strtoupper($order->status) }}
                        </p>
                    </div>
                    <div class="text-right space-y-2">
                        <p class="text-xs uppercase tracking-widest text-gray-400 dark:text-slate-500">Total</p>
                        <p class="text-xl font-black text-brand">AOA {{ number_format($order->total, 2, ',', '.') }}</p>
                        @if ($order->company)
                            <form method="POST" action="{{ route('chat.start') }}">
                                @csrf
                                <input type="hidden" name="company_id" value="{{ $order->company->id }}">
                                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                    Conversar
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('orders.deleteBuyer', $order) }}" x-data="{ confirmDeletePurchaseOpen: false }">
                            @csrf
                            <button type="button" @click="confirmDeletePurchaseOpen = true" class="px-3 py-2 rounded-xl text-xs font-semibold bg-red-50 text-red-600 border border-red-100 hover:bg-red-100 transition-colors dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20">
                                Apagar
                            </button>

                            <div
                                x-show="confirmDeletePurchaseOpen"
                                x-transition.opacity
                                x-cloak
                                class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4"
                            >
                                <div class="absolute inset-0 bg-black/60" @click="confirmDeletePurchaseOpen = false"></div>
                                <div class="relative w-full sm:max-w-md bg-white dark:bg-slate-900 border border-red-100 dark:border-slate-700 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl">
                                    <h3 class="text-lg font-extrabold text-gray-900 dark:text-white text-center">Apagar Compra</h3>
                                    <p class="mt-2 text-sm text-gray-600 dark:text-slate-300 text-center">
                                        Deseja remover o pedido <span class="font-bold">#{{ $order->id }}</span> da sua lista?
                                    </p>
                                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="confirmDeletePurchaseOpen = false"
                                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-gray-700 font-semibold hover:bg-gray-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800"
                                        >
                                            Cancelar
                                        </button>
                                        <button
                                            type="submit"
                                            class="w-full px-4 py-2.5 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700"
                                        >
                                            Sim, apagar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="mt-4 grid md:grid-cols-2 gap-3">
                    @foreach ($order->items as $item)
                        <div class="flex items-center gap-3 rounded-2xl border border-gray-100 p-3 dark:border-slate-700/70">
                            <div class="w-12 h-12 rounded-xl bg-gray-100 border border-gray-200 overflow-hidden dark:bg-slate-800 dark:border-slate-700">
                                @if ($item->product?->imageUrl())
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                @endif
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $item->product?->name ?? 'Produto' }}</p>
                                <p class="text-xs text-gray-500 dark:text-slate-400">Qtd: {{ $item->quantity }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500 dark:bg-slate-900/80 dark:border-slate-700/70 dark:text-slate-400">
                Nenhuma compra registrada ainda.
            </div>
        @endforelse
    </section>

    <div>
        {{ $orders->links() }}
    </div>
</div>
@endsection
