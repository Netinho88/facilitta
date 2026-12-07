@extends('layouts.app')

@section('title', 'Minhas Vendas')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif
    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Minhas Vendas</h1>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Pedidos recebidos pela sua empresa.</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase tracking-widest text-gray-400 dark:text-slate-500">Total</p>
                <p class="text-2xl font-black text-brand">{{ $orders->total() }}</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Vendas confirmadas: AOA {{ number_format($totalEarned, 2, ',', '.') }}</p>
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
                            Comprador: {{ $order->buyer?->name ?? 'Usuario' }}
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">
                            @php
                                $statusLabels = [
                                    'pending_payment' => 'Pendente de aceitação',
                                    'confirmed' => 'Venda aceite',
                                    'processing' => 'Em preparação',
                                    'ready_for_pickup' => 'Pronto para levantamento',
                                    'out_for_delivery' => 'Saiu para entrega',
                                    'completed' => 'Concluído',
                                    'rejected' => 'Recusado',
                                    'cancelled' => 'Cancelado',
                                ];
                            @endphp
                            Pagamento: {{ $order->payment_method === 'facilita_wallet' ? 'Carteira Facilita' : 'Express / confirmação manual' }} • Estado: {{ $statusLabels[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-slate-400">Recebimento: {{ $order->delivery_mode === 'delivery' ? 'Entrega ao domicílio' : 'Levantamento na farmácia' }}</p>
                        @if ($order->delivery_mode === 'delivery' && $order->delivery_latitude !== null && $order->delivery_longitude !== null)
                            <a class="mt-1 inline-block text-xs font-semibold text-brand underline" href="https://maps.google.com/?q={{ $order->delivery_latitude }},{{ $order->delivery_longitude }}" target="_blank" rel="noopener noreferrer">Ver localização de entrega</a>
                        @endif
                        @if ($order->status === 'pending_payment')
                            <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">
                                @if ($order->payment_method === 'facilita_wallet')
                                    O valor está bloqueado na carteira do comprador. Ao aceitar, será transferido para a carteira da farmácia.
                                @else
                                    Confirme apenas depois de verificar que recebeu o pagamento.
                                @endif
                            </p>
                        @endif
                    </div>
                    <div class="text-right space-y-2">
                        <p class="text-xs uppercase tracking-widest text-gray-400 dark:text-slate-500">Total</p>
                        <p class="text-xl font-black text-brand">AOA {{ number_format($order->total, 2, ',', '.') }}</p>
                        @if ($order->buyer)
                            <form method="POST" action="{{ route('chat.start') }}">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                    Conversar
                                </button>
                            </form>
                        @endif
                        @if ($isPharmacy && in_array($order->status, ['confirmed', 'processing', 'ready_for_pickup', 'out_for_delivery'], true))
                            @php
                                $nextAction = $order->status === 'confirmed'
                                    ? 'Iniciar preparação'
                                    : ($order->status === 'processing'
                                        ? ($order->delivery_mode === 'delivery' ? 'Despachar para entrega' : 'Marcar pronto para levantamento')
                                        : ($order->status === 'ready_for_pickup' ? 'Confirmar levantamento' : 'Confirmar entrega'));
                            @endphp
                            <form method="POST" action="{{ route('orders.pharmacy.advance', $order) }}" onsubmit="return confirm('Confirmar a atualização do estado deste pedido?')">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-brand text-xs font-bold text-white hover:bg-orange-600">{{ $nextAction }}</button>
                            </form>
                        @endif
                        @if ($order->status === 'pending_payment')
                            <form method="POST" action="{{ route('orders.confirm', $order) }}" onsubmit="return confirm('Confirma que aceita esta venda e validou o pagamento?')">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 text-xs font-bold text-white hover:bg-emerald-800">
                                    {{ $order->payment_method === 'facilita_wallet' ? 'Aceitar venda e receber saldo' : 'Confirmar pagamento recebido' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('orders.reject', $order) }}" onsubmit="return confirm('Confirma que pretende recusar esta venda?')">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100">
                                    {{ $order->payment_method === 'facilita_wallet' ? 'Recusar e devolver saldo' : 'Recusar venda' }}
                                </button>
                            </form>
                        @endif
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
                Nenhuma venda registrada ainda.
            </div>
        @endforelse
    </section>

    <div>
        {{ $orders->links() }}
    </div>
</div>
@endsection
