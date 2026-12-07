@extends('layouts.app')

@section('title', 'Emergência de sangue')

@section('content')
@php($response = $donationRequest->responses->first())
<div class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6">
    <a href="{{ route('blood.requests.index') }}" class="inline-flex min-h-10 items-center text-sm font-bold text-slate-600 hover:text-red-700">← Voltar aos pedidos</a>
    @if (session('status'))<p class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>@endif
    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <header class="bg-gradient-to-r from-red-700 to-rose-600 p-6 text-white sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-white/75">{{ $donationRequest->hospital ? 'Emergência hospitalar' : 'Pedido de sangue da comunidade' }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-3"><span class="text-5xl font-black">{{ $donationRequest->blood_type }}</span><span class="rounded-full bg-white/15 px-3 py-1 text-xs font-black">{{ $donationRequest->urgencia === 'urgente' ? 'URGÊNCIA ALTA' : strtoupper($donationRequest->urgencia) }}</span></div>
            <p class="mt-3 text-lg font-bold">{{ $donationRequest->quantidade }} {{ $donationRequest->quantidade === 1 ? 'bolsa necessária' : 'bolsas necessárias' }}</p>
        </header>
        <div class="space-y-5 p-6 sm:p-8">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase text-slate-400">Solicitante</p><p class="mt-1 font-bold text-slate-800">{{ $donationRequest->hospital?->nome_oficial ?: 'Pedido de um utilizador' }}</p></div>
                <div class="rounded-xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase text-slate-400">Região aproximada</p><p class="mt-1 font-bold text-slate-800">{{ $donationRequest->municipio ?: $donationRequest->hospital?->municipio }}, {{ $donationRequest->provincia ?: $donationRequest->hospital?->provincia }}</p></div>
            </div>
            <p class="rounded-xl border border-red-100 bg-red-50 p-4 text-sm leading-6 text-red-900">Uma pessoa pode fazer a diferença. O matching é uma recomendação logística; a elegibilidade para doação deve ser confirmada por profissionais de saúde.</p>

            @if ($isOwner)
                <section class="space-y-3 border-t border-slate-100 pt-5">
                    <h2 class="font-black text-slate-900">Pessoas interessadas</h2>
                    @forelse ($donationRequest->responses as $donorResponse)
                        <div class="flex flex-col gap-3 rounded-xl bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div><p class="font-bold text-slate-800">{{ $donorResponse->user->name }}</p><p class="text-xs text-slate-500">{{ ucfirst($donorResponse->status) }}</p></div>
                            @if (in_array($donorResponse->status, ['interessado', 'confirmado'], true))
                                <form method="POST" action="{{ route('chat.start') }}">@csrf<input type="hidden" name="donation_request_id" value="{{ $donationRequest->id }}"><input type="hidden" name="seller_user_id" value="{{ $donorResponse->user_id }}"><button class="min-h-10 rounded-lg bg-red-600 px-3 text-xs font-bold text-white hover:bg-red-700">Contactar</button></form>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Ainda não há respostas.</p>
                    @endforelse
                </section>
            @elseif ($response && in_array($response->status, ['interessado', 'confirmado'], true))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="font-black text-emerald-900">✓ Interesse enviado</p><p class="mt-1 text-sm text-emerald-800">O responsável pelo pedido recebeu a tua manifestação.</p></div>
                <form method="POST" action="{{ route('chat.start') }}">@csrf<input type="hidden" name="donation_request_id" value="{{ $donationRequest->id }}"><button class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-5 text-sm font-black text-white hover:bg-slate-800"><i data-lucide="message-circle" class="h-4 w-4"></i>Contactar {{ $donationRequest->hospital ? 'hospital' : 'solicitante' }}</button></form>
            @elseif (auth()->user()->is_donor && auth()->user()->disponivel_emergencia)
                <form method="POST" action="{{ route('facilita-vida.emergencies.response', $donationRequest) }}">@csrf<button class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-5 text-sm font-black text-white hover:bg-red-700"><i data-lucide="heart" class="h-4 w-4"></i>Quero ajudar</button></form>
            @else
                <a href="{{ route('facilita-vida.become-donor') }}" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl border border-red-200 px-5 text-sm font-bold text-red-700">Configurar perfil de doador</a>
            @endif
        </div>
    </article>
</div>
@endsection
