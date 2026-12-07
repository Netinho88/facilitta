@extends('layouts.admin')

@section('title', 'Detalhe da doação')
@section('page_title', 'Detalhe da doação direta')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <a href="{{ route('admin.direct-donations') }}" class="text-sm font-bold text-brand">← Voltar ao histórico</a>
    <section class="grid gap-4 rounded-2xl border border-gray-100 bg-white p-5 sm:grid-cols-2">
        <div><p class="text-xs uppercase text-gray-500">Operação #{{ $directDonation->id }}</p><h2 class="mt-1 break-all font-mono text-sm font-bold">{{ $directDonation->transfer_reference }}</h2></div>
        <div><p class="text-xs uppercase text-gray-500">Estado</p><p class="mt-1 font-bold">{{ $directDonation->status === 'completed' ? 'Concluída' : 'Rejeitada/falhada' }}{{ $directDonation->failure_code ? ' · '.$directDonation->failure_code : '' }}</p></div>
        <div><p class="text-xs uppercase text-gray-500">Doador</p><p class="mt-1 font-semibold">{{ $directDonation->donor->name ?? 'Conta removida' }} <span class="block text-xs text-gray-500">{{ $directDonation->donor->email ?? '' }}</span></p></div>
        <div><p class="text-xs uppercase text-gray-500">Destinatário</p><p class="mt-1 font-semibold">{{ $directDonation->recipient->name ?? 'Conta removida' }} <span class="block text-xs text-gray-500">{{ $directDonation->recipient->email ?? '' }}</span></p></div>
        <div><p class="text-xs uppercase text-gray-500">Valor</p><p class="mt-1 font-bold">{{ $directDonation->amount === null ? '—' : number_format((float) $directDonation->amount, 2, ',', '.') . ' Kz' }}</p></div>
        <div><p class="text-xs uppercase text-gray-500">Criada</p><p class="mt-1">{{ optional($directDonation->created_at)->format('d/m/Y H:i:s') }}</p></div>
    </section>

    <section class="space-y-3 rounded-2xl border border-gray-100 bg-white p-5">
        <h2 class="font-black">Registos financeiros</h2>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="text-gray-500"><tr><th class="py-2">ID</th><th class="py-2">Tipo</th><th class="py-2">Carteira</th><th class="py-2">Valor</th><th class="py-2">Data</th></tr></thead><tbody>@forelse ($directDonation->transactions as $transaction)<tr class="border-t"><td class="py-2">{{ $transaction->id }}</td><td class="py-2">{{ $transaction->type }}</td><td class="py-2">{{ $transaction->wallet_id }}</td><td class="py-2">{{ number_format((float) $transaction->amount, 2, ',', '.') }} Kz</td><td class="py-2">{{ optional($transaction->created_at)->format('d/m/Y H:i:s') }}</td></tr>@empty<tr><td colspan="5" class="py-4 text-gray-500">Sem lançamentos financeiros associados.</td></tr>@endforelse</tbody></table></div>
    </section>

    <section class="space-y-3 rounded-2xl border border-gray-100 bg-white p-5">
        <h2 class="font-black">Eventos técnicos</h2>
        <ul class="divide-y">@forelse ($directDonation->events as $event)<li class="py-3"><p class="font-semibold">{{ $event->event_type }}{{ $event->detail_code ? ' · '.$event->detail_code : '' }}</p><p class="text-xs text-gray-500">{{ $event->actor->name ?? 'Sistema' }} · {{ optional($event->created_at)->format('d/m/Y H:i:s') }}</p></li>@empty<li class="py-3 text-sm text-gray-500">Sem eventos registados.</li>@endforelse</ul>
    </section>
</div>
@endsection
