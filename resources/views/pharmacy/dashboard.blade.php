@extends('layouts.pharmacy')

@section('title', 'Painel da Farmácia')

@section('content')
<div class="space-y-6">
    <section class="rounded-3xl border border-orange-100 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand">Painel operacional</p>
                <h1 class="mt-2 text-2xl font-black text-gray-900 dark:text-white">{{ $pharmacy->company->company_name }}</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">{{ $pharmacy->company->municipality }}, {{ $pharmacy->company->province }}{{ $pharmacy->neighborhood ? ' · '.$pharmacy->neighborhood : '' }}</p>
            </div>
            <span class="inline-flex w-fit rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-800">Farmácia aprovada</span>
        </div>
        @if (session('status'))<div class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Ofertas ativas', $activeOffers], ['Stock vendável', number_format($availableUnits, 0, ',', '.')], ['Ofertas com stock baixo', $lowStockOffers], ['Ofertas sem stock vendável', $noStockOffers], ['Lotes próximos da validade ('.$pharmacy->expiry_alert_days.' dias)', $nearExpiryBatches], ['Lotes expirados com unidades', $expiredBatches], ['Unidades expiradas', number_format($expiredUnits, 0, ',', '.')]] as [$label, $value])
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ $value }}</p></div>
        @endforeach
        <a href="{{ route('orders.sales') }}" class="rounded-2xl border border-orange-200 bg-orange-50 p-5 transition hover:border-orange-400 dark:border-slate-700 dark:bg-slate-900"><p class="text-sm text-slate-600 dark:text-slate-300">Vendas pendentes</p><p class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ $companyPendingOrders }}</p><span class="mt-2 inline-block text-sm font-bold text-brand">Abrir vendas e aceitar pedidos →</span></a>
    </section>

    <section class="grid gap-4 md:grid-cols-2">
        <a href="{{ route('pharmacy.inventory') }}" class="rounded-2xl border border-orange-200 bg-orange-50 p-5 transition hover:border-orange-400 dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-bold text-slate-900 dark:text-white">Catálogo e stock</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Gerir ofertas, lotes, validades, ajustes e importações CSV.</p><span class="mt-4 inline-block text-sm font-bold text-brand">Abrir gestão →</span>
        </a>
        <a href="{{ route('pharmacy.inventory.batches') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900"><h2 class="font-bold text-slate-900 dark:text-white">Lotes e validade</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Pesquisar lotes, acompanhar validade e abrir o histórico de movimentos.</p><span class="mt-4 inline-block text-sm font-bold text-brand">Consultar lotes →</span></a>
        <a href="{{ route('medicines.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-bold text-slate-900 dark:text-white">Comparação pública de medicamentos</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Consultar os medicamentos e preços publicados por farmácias aprovadas.</p><span class="mt-4 inline-block text-sm font-bold text-brand">Ver comparação →</span>
        </a>
        <a href="{{ route('orders.sales') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-bold text-slate-900 dark:text-white">Vendas</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Acompanhar pedidos associados à empresa no marketplace atual.</p><span class="mt-4 inline-block text-sm font-bold text-brand">Ver vendas →</span>
        </a>
        <a href="{{ route('my-company.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-bold text-slate-900 dark:text-white">Dados da empresa</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Consultar os dados comerciais associados ao registo da farmácia.</p><span class="mt-4 inline-block text-sm font-bold text-brand">Abrir perfil →</span>
        </a>
        <a href="{{ route('profile.public', auth()->user()) }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-bold text-slate-900 dark:text-white">Perfil público</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Pré-visualizar a página da farmácia apresentada aos clientes.</p><span class="mt-4 inline-block text-sm font-bold text-brand">Ver página pública →</span>
        </a>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
        <div class="border-b border-slate-200 p-5 dark:border-slate-700"><h2 class="font-bold text-slate-900 dark:text-white">Movimentações recentes</h2><p class="mt-1 text-sm text-slate-500">Registo de receções e ajustes de stock.</p></div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800"><tr><th class="px-5 py-3">Data</th><th class="px-5 py-3">Medicamento</th><th class="px-5 py-3">Lote</th><th class="px-5 py-3">Tipo</th><th class="px-5 py-3">Quantidade</th><th class="px-5 py-3">Responsável</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($recentMovements as $movement)
                    <tr><td class="whitespace-nowrap px-5 py-3">{{ $movement->created_at->format('d/m/Y H:i') }}</td><td class="px-5 py-3">{{ $movement->offer->medicine->name }}</td><td class="px-5 py-3">{{ $movement->batch ? $movement->batch->batch_number : ($movement->reference ?: '—') }}</td><td class="px-5 py-3">{{ $movement->movement_type }}</td><td class="px-5 py-3">{{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}</td><td class="px-5 py-3">{{ $movement->actor->name ?? 'Sistema' }}<span class="block text-xs text-slate-500">{{ $movement->reason ?: '' }}</span></td></tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Ainda não existem movimentações de stock.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>
@endsection
