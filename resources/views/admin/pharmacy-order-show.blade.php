@extends('layouts.admin')

@section('title', 'Pedido farmacêutico #'.$order->id)
@section('page_title', 'Pedido farmacêutico #'.$order->id)

@section('content')
<div class="space-y-5">
    <a class="text-sm font-semibold text-brand" href="{{ route('admin.pharmacy-orders.index') }}">← Voltar aos pedidos</a>
    <section class="grid gap-4 rounded-2xl border bg-white p-5 md:grid-cols-4">
        <div><div class="text-xs text-slate-500">Cliente</div><div class="font-semibold">{{ $order->buyer->name ?? '—' }}</div></div>
        <div><div class="text-xs text-slate-500">Farmácia</div><div class="font-semibold">{{ $order->pharmacy->company->company_name ?? '—' }}</div></div>
        <div><div class="text-xs text-slate-500">Forma de pagamento / estado do pedido</div><div>{{ $order->payment_method ?: 'Não definido' }} · {{ $order->status }}</div></div>
        <div><div class="text-xs text-slate-500">Entrega / total</div><div>{{ $order->fulfillment_mode ?: 'Não definido' }} · {{ number_format((float) $order->total, 2, ',', '.') }} Kz</div><div>{{ optional($order->created_at)->format('d/m/Y H:i') }}</div></div>
    </section>
    <section class="overflow-x-auto rounded-2xl border bg-white p-5">
        <h2 class="mb-3 text-lg font-bold">Linhas farmacêuticas</h2>
        <table class="min-w-full text-sm"><thead><tr class="text-left text-xs uppercase text-slate-500"><th class="p-2">Medicamento</th><th class="p-2">Detalhes</th><th class="p-2">Quantidade</th><th class="p-2">Preço unitário</th><th class="p-2">Subtotal</th><th class="p-2">Farmácia</th></tr></thead><tbody>
        @foreach($order->items as $item)
            <tr class="border-t"><td class="p-2">{{ $item->medicine_name_snapshot }}</td><td class="p-2">{{ collect([$item->active_ingredient_snapshot, $item->strength_snapshot, $item->dosage_form_snapshot, $item->presentation_snapshot])->filter()->join(' · ') ?: '—' }}</td><td class="p-2">{{ $item->quantity }}</td><td class="p-2">{{ number_format((float) $item->unit_price, 2, ',', '.') }} Kz</td><td class="p-2">{{ number_format((float) $item->subtotal, 2, ',', '.') }} Kz</td><td class="p-2">{{ $item->pharmacy->company->company_name ?? '—' }}</td></tr>
        @endforeach
        </tbody></table>
    </section>
    <section class="space-y-3 rounded-2xl border bg-white p-5">
        <h2 class="text-lg font-bold">Reservas e movimentos</h2>
        @foreach($order->items as $item)
            @foreach($item->reservationOperations as $operation)
                <article class="rounded-xl border p-4">
                    <div class="grid gap-2 text-sm md:grid-cols-4"><div><span class="text-slate-500">Referência</span><div class="break-all font-mono">{{ $operation->operation_reference }}</div></div><div><span class="text-slate-500">Estado</span><div>{{ $operation->status }} · {{ optional($operation->reserved_at)->format('d/m/Y H:i') }}</div></div><div><span class="text-slate-500">Quantidade / expira</span><div>{{ $operation->quantity }} · {{ optional($operation->expires_at)->format('d/m/Y H:i') }}</div></div><div><span class="text-slate-500">Responsável</span><div>{{ $operation->transitionActor->name ?? ($operation->status === 'reserved' ? ($operation->creator->name ?? 'Sistema') : 'Sistema') }}</div></div></div>
                    <div class="mt-2 text-xs text-slate-500">Libertada: {{ optional($operation->released_at)->format('d/m/Y H:i') ?: '—' }} · Consumida: {{ optional($operation->consumed_at)->format('d/m/Y H:i') ?: '—' }}</div>
                    <div class="mt-3 text-xs text-slate-600">Lotes: @foreach($operation->allocations as $allocation){{ $allocation->batch->batch_number ?? 'lote removido' }} ({{ $allocation->quantity }})@if(!$loop->last), @endif @endforeach</div>
                    <div class="mt-2 text-xs text-slate-600">Motivo: {{ $operation->transition_reason ?: '—' }}</div>
                </article>
            @endforeach
        @endforeach
        @if($movements->isNotEmpty())
            <div class="overflow-x-auto pt-3"><h3 class="mb-2 font-semibold">Livro de movimentos</h3><table class="min-w-full text-sm"><thead><tr class="text-left text-xs uppercase text-slate-500"><th class="p-2">Tipo</th><th class="p-2">Lote</th><th class="p-2">Alteração</th><th class="p-2">Motivo</th><th class="p-2">Responsável</th><th class="p-2">Data</th></tr></thead><tbody>@foreach($movements as $movement)<tr class="border-t"><td class="p-2">{{ $movement->movement_type }}</td><td class="p-2">{{ $movement->batch->batch_number ?? '—' }}</td><td class="p-2">{{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}</td><td class="p-2">{{ $movement->reason ?: '—' }}</td><td class="p-2">{{ $movement->actor->name ?? 'Sistema' }}</td><td class="p-2">{{ optional($movement->created_at)->format('d/m/Y H:i') }}</td></tr>@endforeach</tbody></table></div>
        @endif
    </section>
    <section class="overflow-x-auto rounded-2xl border bg-white p-5">
        <h2 class="mb-3 text-lg font-bold">Eventos de auditoria</h2>
        <table class="min-w-full text-sm"><thead><tr class="text-left text-xs uppercase text-slate-500"><th class="p-2">Evento</th><th class="p-2">Resultado</th><th class="p-2">Utilizador afetado</th><th class="p-2">Registo</th><th class="p-2">Data</th></tr></thead><tbody>
        @forelse($auditEvents as $event)
            <tr class="border-t"><td class="p-2">{{ $event->action ?: '—' }}</td><td class="p-2">{{ $event->status }}</td><td class="p-2">{{ $event->affectedUser->name ?? 'Sistema' }}</td><td class="p-2 break-all text-xs">{{ $event->reason }}</td><td class="p-2">{{ optional($event->created_at)->format('d/m/Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="5" class="p-3 text-slate-500">Sem eventos de auditoria para este pedido.</td></tr>
        @endforelse
        </tbody></table>
    </section>
</div>
@endsection
