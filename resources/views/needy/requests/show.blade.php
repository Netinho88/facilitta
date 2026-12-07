@extends('layouts.app')
@section('title', 'Pedido de ajuda')
@section('content')
<div class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6"><a href="{{ route('needy.requests.index') }}" class="text-sm font-bold text-slate-600">← Voltar aos pedidos</a>@if(session('status'))<p class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>@endif
<article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"><header class="bg-gradient-to-r from-red-700 to-rose-600 p-6 text-white sm:p-8"><p class="text-xs font-bold uppercase tracking-widest">Pedido de ajuda · {{ $helpRequest->category }}</p><div class="mt-2 flex items-center justify-between gap-3"><h1 class="text-2xl font-black">{{ $helpRequest->title }}</h1><span class="rounded-full bg-white/20 px-3 py-1 text-xs font-black">{{ strtoupper($helpRequest->urgency) }}</span></div></header><div class="space-y-4 p-6 sm:p-8"><p class="whitespace-pre-line text-slate-700">{{ $helpRequest->description }}</p><p class="rounded-xl bg-slate-50 p-4 text-sm font-bold text-slate-700">{{ $helpRequest->municipio }}, {{ $helpRequest->provincia }} · {{ $helpRequest->created_at->diffForHumans() }}</p><p class="text-xs text-slate-500">O contacto é feito através da plataforma. Não são publicados email, telefone, endereço exato ou documentos.</p>
@if($isOwner)
<form method="POST" action="{{ route('needy.requests.close', $helpRequest) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')<button name="status" value="fulfilled" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">Marcar como atendido</button><button name="status" value="cancelled" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold">Cancelar pedido</button></form>
<section class="space-y-2 border-t pt-4"><h2 class="font-black">Pessoas interessadas</h2>@forelse($helpRequest->responses as $item)<form method="POST" action="{{ route('chat.start') }}" class="flex items-center justify-between rounded-xl bg-slate-50 p-3">@csrf<input type="hidden" name="help_request_id" value="{{ $helpRequest->id }}"><input type="hidden" name="helper_user_id" value="{{ $item->user_id }}"><span>{{ $item->user->name }}</span><button class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white">Contactar</button></form>@empty<p class="text-sm text-slate-500">Ainda sem manifestações.</p>@endforelse</section>
@elseif($response)<div class="rounded-xl bg-emerald-50 p-4 font-bold text-emerald-800">✓ Interesse registado; o responsável recebeu a tua manifestação.</div>
<div class="grid gap-3 sm:grid-cols-2"><form method="POST" action="{{ route('chat.start') }}">@csrf<input type="hidden" name="help_request_id" value="{{ $helpRequest->id }}"><button class="min-h-12 w-full rounded-xl bg-slate-950 px-4 font-bold text-white">💬 Ajudar de outra forma · Contactar</button></form><a href="{{ route('wallet.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-orange-200 px-4 text-sm font-bold text-orange-700 hover:bg-orange-50">Ver Carteira Facilita</a></div>
@if($financialContribution)<div class="rounded-xl bg-orange-50 p-4 text-sm font-semibold text-orange-900">A tua ajuda financeira de {{ number_format((float) $financialContribution->amount, 2, ',', '.') }} Kz já foi enviada para este pedido.</div>
@elseif($helpRequest->status === 'active')<form method="POST" action="{{ route('needy.requests.financial-help', $helpRequest) }}" data-wallet-form data-wallet-always class="space-y-4 rounded-2xl border border-orange-100 bg-orange-50/60 p-4 sm:p-5">@csrf
<div><h2 class="font-black text-slate-900">💰 Ajudar com dinheiro</h2><p class="mt-1 text-sm text-slate-600">Saldo disponível: <strong>{{ number_format((float) ($walletBalance ?? 0), 2, ',', '.') }} Kz</strong></p></div>
<label class="block text-sm font-bold text-slate-700">Valor da ajuda (Kz)<input type="number" name="amount" min="1" max="9999999999.99" step="0.01" value="{{ old('amount', 1) }}" required class="mt-1 w-full rounded-xl border-slate-200 bg-white px-3 py-3 font-normal focus:border-orange-500 focus:ring-orange-500"><span class="mt-1 block text-xs font-normal text-slate-500">Mínimo: 1 Kz. A transferência será confirmada com o PIN da carteira.</span></label>
<p class="rounded-xl bg-white p-3 text-sm text-slate-700">Estás prestes a enviar <strong id="solidarity-amount-preview">1,00 Kz</strong> para este pedido de ajuda.</p>
@if($errors->has('wallet') || $errors->has('amount') || $errors->has('wallet_pin'))<p class="rounded-lg bg-red-100 p-3 text-sm font-semibold text-red-800">{{ $errors->first('wallet') ?: ($errors->first('amount') ?: $errors->first('wallet_pin')) }}</p>@endif
<input type="hidden" name="wallet_pin" value=""><button class="min-h-12 w-full rounded-xl bg-orange-600 px-4 font-black text-white hover:bg-orange-700">Confirmar ajuda financeira</button></form>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var amountInput = document.querySelector('input[name="amount"]');
    var preview = document.getElementById('solidarity-amount-preview');
    if (!amountInput || !preview) return;
    amountInput.addEventListener('input', function () {
        var value = Number(amountInput.value || 0);
        preview.textContent = value.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Kz';
    });
});
</script>
@endif
@elseif($helpRequest->status === 'active' && auth()->user()->type === 'user')<form method="POST" action="{{ route('needy.requests.respond', $helpRequest) }}">@csrf<button class="min-h-12 w-full rounded-xl bg-red-600 px-4 font-black text-white">❤️ Quero ajudar</button></form>
@else<span class="rounded-xl bg-slate-100 px-4 py-3 text-sm font-bold text-slate-600">Estado do pedido: {{ $helpRequest->status }}</span>@endif
</div></article></div>
@endsection
