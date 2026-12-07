@extends('layouts.pharmacy')
@section('title', 'Catálogo e stock')
@section('content')
<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <form method="POST" action="{{ route('pharmacy.inventory.expiry-window') }}" class="flex flex-wrap items-end gap-2">@csrf @method('PATCH')<label class="text-sm font-semibold">Alertar validade até (dias)<input type="number" name="expiry_alert_days" min="1" max="365" value="{{ $pharmacy->expiry_alert_days }}" required class="mt-1 block w-36 rounded-lg border-slate-300"></label><button class="rounded-lg border px-4 py-2 font-bold">Guardar</button></form>
        <div class="flex flex-wrap gap-2"><form method="POST" action="{{ route('pharmacy.inventory.alerts.check') }}">@csrf<button class="rounded-lg bg-brand px-4 py-2 font-bold text-white">Verificar alertas</button></form><a href="{{ route('pharmacy.inventory.batches') }}" class="rounded-lg border px-4 py-2 font-bold">Pesquisar lotes</a></div>
    </div>
    <p class="mt-2 text-xs text-slate-500">A verificação manual é deduplicada por mudança de estado. Alertas automáticos por calendário dependem de scheduler, ainda não configurado.</p>
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-lg font-black">Adicionar oferta de medicamento</h2>
    <p class="mt-1 text-sm text-slate-500">As farmácias partilham o catálogo global; cada oferta tem preço e lotes próprios.</p>
    <form method="POST" action="{{ route('pharmacy.inventory.offer') }}" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">@csrf
        <select name="medicine_id" required class="rounded-lg border-slate-300"><option value="">Selecionar medicamento</option>@foreach ($medicines as $medicine)<option value="{{ $medicine->id }}">{{ $medicine->name }} · {{ $medicine->strength }} · {{ $medicine->dosage_form }}</option>@endforeach</select>
        <input name="sku" maxlength="80" placeholder="SKU interno (opcional)" class="rounded-lg border-slate-300">
        <input type="number" name="price" min="0" step="0.01" required placeholder="Preço em Kz" class="rounded-lg border-slate-300">
        <button class="rounded-lg bg-brand px-4 py-2 font-bold text-white">Guardar oferta</button>
    </form>
</section>

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-black">Importar stock por CSV</h2><p class="text-sm text-slate-500">Até 500 linhas; a importação é validada inteira e cria as ofertas, lotes e movimentos numa transação.</p></div></div>
    <form method="POST" action="{{ route('pharmacy.inventory.import') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">@csrf<input type="file" name="file" accept=".csv,.txt,text/csv" required class="max-w-full rounded-lg border p-2"><button class="rounded-lg border border-brand px-4 py-2 font-bold text-brand">Importar CSV</button></form>
    <details class="mt-3 text-sm text-slate-600"><summary class="cursor-pointer font-semibold">Formato esperado</summary><pre class="mt-2 overflow-x-auto rounded-lg bg-slate-50 p-3">catalog_code,price,batch_number,expires_on,quantity
MED-001,1250.00,LOTE-2026-01,2027-06-30,50</pre><p class="mt-2">O código do medicamento deve existir no catálogo global. Datas no formato AAAA-MM-DD. Ficheiros Excel devem ser exportados para CSV antes da importação; não há biblioteca Excel instalada no projeto.</p></details>
</section>

<section class="space-y-4">
    <h2 class="text-xl font-black">Ofertas e lotes</h2>
    @forelse ($offers as $offer)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="font-black">{{ $offer->medicine->name }}</h3><p class="text-sm text-slate-500">{{ $offer->medicine->active_ingredient }} · {{ $offer->medicine->strength }} · {{ $offer->medicine->dosage_form }} · {{ $offer->medicine->presentation }}</p><p class="mt-1 text-sm font-semibold">{{ number_format((float) $offer->price, 2, ',', '.') }} Kz · SKU {{ $offer->sku ?: '—' }} · {{ $offer->is_active ? 'Ativa' : 'Inativa' }}</p></div><div class="flex flex-wrap gap-2"><form method="POST" action="{{ route('pharmacy.inventory.low-stock', $offer) }}" class="flex items-center gap-2">@csrf @method('PATCH')<label class="text-xs">Alerta de stock baixo<input type="number" name="low_stock_threshold" min="0" max="4294967295" value="{{ $offer->low_stock_threshold }}" placeholder="Desativado" class="mt-1 block w-36 rounded border-slate-300"></label><button class="rounded-lg border px-3 py-2 text-sm font-bold">Guardar limite</button></form><form method="POST" action="{{ route('pharmacy.inventory.offer.toggle', $offer) }}">@csrf @method('PATCH')<button class="rounded-lg border px-3 py-2 text-sm font-bold">{{ $offer->is_active ? 'Desativar oferta' : 'Ativar oferta' }}</button></form></div></div>
            <form method="POST" action="{{ route('pharmacy.inventory.batches.store', $offer) }}" class="mt-4 grid gap-2 rounded-xl bg-slate-50 p-3 sm:grid-cols-2 xl:grid-cols-5">@csrf
                <input name="batch_number" required maxlength="100" placeholder="Número do lote" class="rounded-lg border-slate-300">
                <input type="date" name="expires_on" required min="{{ now()->addDay()->toDateString() }}" class="rounded-lg border-slate-300" aria-label="Validade">
                <input type="number" name="quantity" required min="1" max="2147483647" placeholder="Quantidade recebida" class="rounded-lg border-slate-300">
                <input type="number" name="unit_cost" step="0.01" min="0" placeholder="Custo unitário (opcional)" class="rounded-lg border-slate-300">
                <input name="reference" maxlength="120" placeholder="Referência/documento (opcional)" class="rounded-lg border-slate-300">
                <input name="reason" maxlength="255" placeholder="Observação (opcional)" class="rounded-lg border-slate-300">
                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white">Receber lote</button>
            </form>
            <div class="mt-4 overflow-x-auto"><table class="w-full text-left text-sm"><thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Lote</th><th class="py-2">Validade</th><th class="py-2">Recebido</th><th class="py-2">Disponível</th>@if ((int) $pharmacy->company->user_id === (int) auth()->id())<th class="py-2">Custo unitário</th>@endif<th class="py-2">Ajuste auditado</th><th class="py-2">Baixa expiração</th></tr></thead><tbody>
            @forelse ($offer->batches as $batch)
                <tr class="border-t"><td class="py-2 font-mono">{{ $batch->batch_number }}</td><td class="py-2 {{ $batch->expires_on->toDateString() <= now()->toDateString() ? 'font-bold text-red-700' : '' }}">{{ $batch->expires_on->format('d/m/Y') }}{{ $batch->expires_on->toDateString() <= now()->toDateString() ? ' · expirado' : '' }}</td><td class="py-2">{{ $batch->quantity_received }}</td><td class="py-2">{{ $batch->quantity_available }}</td>@if ((int) $pharmacy->company->user_id === (int) auth()->id())<td class="py-2">{{ $batch->unit_cost === null ? '—' : number_format((float) $batch->unit_cost, 2, ',', '.').' Kz' }}</td>@endif<td class="py-2"><form method="POST" action="{{ route('pharmacy.inventory.batches.adjust', [$offer, $batch]) }}" class="flex flex-wrap gap-2">@csrf @method('PATCH')<input type="number" name="quantity_change" required min="-2147483647" max="2147483647" placeholder="+/- unidades" class="w-32 rounded border-slate-300"><input name="reason" required maxlength="255" placeholder="Motivo" class="min-w-32 flex-1 rounded border-slate-300"><button class="rounded bg-slate-100 px-3 py-1 font-bold">Registar</button></form></td><td class="py-2">@if ($batch->quantity_available > 0 && $batch->expires_on->toDateString() <= now()->toDateString())<form method="POST" action="{{ route('pharmacy.inventory.batches.write-off-expired', [$offer, $batch]) }}" class="flex gap-2">@csrf<input name="reason" required maxlength="255" value="Produto expirado" class="w-40 rounded border-slate-300"><button class="rounded bg-red-50 px-3 py-1 font-bold text-red-700">Dar baixa</button></form>@else — @endif</td></tr>
            @empty<tr><td colspan="7" class="py-4 text-slate-500">Sem lotes. A oferta não aparece na comparação pública até ter stock válido.</td></tr>@endforelse
            </tbody></table></div>
        </article>
    @empty<div class="rounded-2xl border border-dashed bg-white p-8 text-center text-slate-500">Adicione medicamentos do catálogo global para começar.</div>@endforelse
    {{ $offers->links() }}
</section>

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="text-lg font-black">Movimentações recentes</h2><div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm"><thead class="text-slate-500"><tr><th class="py-2">Data</th><th class="py-2">Medicamento</th><th class="py-2">Movimento</th><th class="py-2">Quantidade</th><th class="py-2">Lote/referência</th><th class="py-2">Responsável</th><th class="py-2">Motivo</th></tr></thead><tbody>
@forelse ($movements as $movement)<tr class="border-t"><td class="py-2">{{ $movement->created_at->format('d/m/Y H:i') }}</td><td class="py-2">{{ $movement->offer->medicine->name }}</td><td class="py-2">{{ $movement->movement_type }}</td><td class="py-2">{{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}</td><td class="py-2">{{ $movement->batch->batch_number ?? $movement->reference ?? '—' }}</td><td class="py-2">{{ $movement->actor->name ?? 'Sistema' }}</td><td class="py-2">{{ $movement->reason }}</td></tr>@empty<tr><td colspan="7" class="py-5 text-center text-slate-500">Ainda não há movimentos de stock.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
