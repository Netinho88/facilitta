@extends('layouts.admin')

@section('title', 'Doações diretas')
@section('page_title', 'Doações diretas')

@section('content')
<div class="space-y-5">
    <form method="GET" class="grid gap-3 rounded-2xl border border-gray-100 bg-white p-4 md:grid-cols-6">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Doador, destinatário ou referência" class="rounded-lg border-gray-200 md:col-span-2">
        <select name="status" class="rounded-lg border-gray-200"><option value="">Todos os estados</option><option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Concluída</option><option value="failed" {{ ($filters['status'] ?? '') === 'failed' ? 'selected' : '' }}>Rejeitada/falhada</option></select>
        <select name="event" class="rounded-lg border-gray-200"><option value="">Todos os eventos</option>@foreach (['completed' => 'Concluída', 'rejected' => 'Rejeitada', 'duplicate_submission' => 'Repetição', 'idempotency_conflict' => 'Conflito de chave'] as $value => $label)<option value="{{ $value }}" {{ ($filters['event'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-lg border-gray-200" aria-label="Data inicial">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-lg border-gray-200" aria-label="Data final">
        <div class="flex gap-2 md:col-span-6"><button class="rounded-lg bg-brand px-4 py-2 font-bold text-white">Filtrar</button><a href="{{ route('admin.direct-donations') }}" class="rounded-lg border border-gray-200 px-4 py-2 font-bold text-gray-600">Limpar</a></div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-100 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">Referência</th><th class="px-4 py-3">Doador</th><th class="px-4 py-3">Destinatário</th><th class="px-4 py-3">Valor</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3">Data</th><th class="px-4 py-3"></th></tr></thead>
            <tbody>
            @forelse ($donations as $donation)
                <tr class="border-t border-gray-100"><td class="px-4 py-3 font-mono text-xs">{{ $donation->transfer_reference }}</td><td class="px-4 py-3">{{ $donation->donor->name ?? 'Conta removida' }}</td><td class="px-4 py-3">{{ $donation->recipient->name ?? 'Conta removida' }}</td><td class="px-4 py-3">{{ $donation->amount === null ? '—' : number_format((float) $donation->amount, 2, ',', '.') . ' Kz' }}</td><td class="px-4 py-3">{{ $donation->status === 'completed' ? 'Concluída' : 'Rejeitada/falhada' }}{{ $donation->failure_code ? ' · '.$donation->failure_code : '' }}</td><td class="px-4 py-3">{{ optional($donation->created_at)->format('d/m/Y H:i:s') }}</td><td class="px-4 py-3"><a class="font-bold text-brand" href="{{ route('admin.direct-donations.show', $donation) }}">Detalhes</a></td></tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Não há operações para estes filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $donations->links() }}

    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-black text-gray-900">Doações registadas no histórico da carteira</h2>
            <p class="text-sm text-gray-500">Inclui operações dos fluxos anteriores de ajuda financeira.</p>
        </div>
        <div class="overflow-x-auto rounded-2xl border border-gray-100 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">Referência</th><th class="px-4 py-3">Doador</th><th class="px-4 py-3">Destinatário</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Valor</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3">Data</th></tr></thead>
                <tbody>
                @forelse ($walletDonations as $transaction)
                    <tr class="border-t border-gray-100">
                        <td class="px-4 py-3 font-mono text-xs">{{ $transaction->transfer_reference ?: 'Lançamento #'.$transaction->id }}</td>
                        <td class="px-4 py-3">{{ $transaction->fromUser->name ?? 'Conta removida' }}</td>
                        <td class="px-4 py-3">{{ $transaction->toUser->name ?? 'Conta removida' }}</td>
                        <td class="px-4 py-3">{{ $transaction->type === 'solidarity_help_out' ? 'Ajuda financeira' : 'Doação direta' }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $transaction->amount, 2, ',', '.') }} Kz</td>
                        <td class="px-4 py-3">Concluída (livro financeiro)</td>
                        <td class="px-4 py-3">{{ optional($transaction->created_at)->format('d/m/Y H:i:s') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Não há outras doações no histórico da carteira.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $walletDonations->links() }}
    </section>
</div>
@endsection
