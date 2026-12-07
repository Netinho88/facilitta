@extends('layouts.admin')

@section('title', 'Pedidos farmacêuticos')
@section('page_title', 'Pedidos farmacêuticos')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.pharmacy-orders.index') }}" class="grid gap-3 rounded-2xl border bg-white p-4 md:grid-cols-5">
        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Pedido, cliente, farmácia ou referência" class="rounded-lg border-gray-300 md:col-span-2">
        <input name="status" value="{{ $filters['status'] ?? '' }}" placeholder="Estado do pedido" class="rounded-lg border-gray-300">
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-lg border-gray-300">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-lg border-gray-300">
        <button class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white md:col-span-5 md:justify-self-end">Pesquisar</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="p-3">Pedido</th><th class="p-3">Cliente</th><th class="p-3">Farmácia</th><th class="p-3">Medicamentos</th><th class="p-3">Total</th><th class="p-3">Estado</th><th class="p-3">Data</th><th class="p-3"></th></tr></thead>
            <tbody>
            @forelse($orders as $order)
                <tr class="border-t align-top">
                    <td class="p-3 font-mono">#{{ $order->id }}</td>
                    <td class="p-3">{{ $order->buyer->name ?? '—' }}</td>
                    <td class="p-3">{{ $order->pharmacy->company->company_name ?? '—' }}</td>
                    <td class="p-3">{{ $order->items->sum('quantity') }} unidade(s)<span class="block text-xs text-slate-500">{{ $order->items->pluck('medicine_name_snapshot')->take(2)->join(', ') }}</span></td>
                    <td class="p-3">{{ number_format((float) $order->total, 2, ',', '.') }} Kz</td>
                    <td class="p-3">{{ $order->status }}<span class="block text-xs text-slate-500">Pagamento: {{ $order->payment_method ?: 'pendente' }}</span></td>
                    <td class="p-3">{{ optional($order->created_at)->format('d/m/Y H:i') }}</td>
                    <td class="p-3"><a class="font-semibold text-brand" href="{{ route('admin.pharmacy-orders.show', $order) }}">Detalhes</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-8 text-center text-slate-500">Ainda não existem pedidos farmacêuticos registados.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="border-t p-4">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
