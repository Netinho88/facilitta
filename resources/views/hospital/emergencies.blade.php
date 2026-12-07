@extends('layouts.hospital')

@section('title', 'Emergências')

@section('content')
<section class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-600">Fluxo de sangue</p>
        <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">Emergências ativas</h2>
        <p class="mt-1 text-sm text-slate-500">Pedidos atuais, estado e ações disponíveis.</p>
    </div>
    <span class="w-fit rounded-full bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700">{{ $requests->total() }} pedido(s)</span>
</section>

<form method="POST" action="{{ route('hospital.emergencies.store') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    @csrf
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <label class="space-y-1.5 text-sm font-semibold text-slate-600">
            Grupo sanguíneo
            <select name="blood_type" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
                @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group)
                    <option value="{{ $group }}">{{ $group }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1.5 text-sm font-semibold text-slate-600">
            Quantidade
            <input type="number" min="1" name="quantidade" required placeholder="Bolsas" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
        </label>
        <label class="space-y-1.5 text-sm font-semibold text-slate-600">
            Urgência
            <select name="urgencia" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
                <option value="normal">Normal</option>
                <option value="urgente">Urgente</option>
                <option value="emergencia">Emergência</option>
            </select>
        </label>
        <label class="space-y-1.5 text-sm font-semibold text-slate-600 sm:col-span-2 xl:col-span-1">
            Mensagem
            <input type="text" name="mensagem" maxlength="2000" placeholder="Informação relevante" class="w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
        </label>
    </div>
    <div class="mt-4 flex justify-end">
        <button type="submit" class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-700">Criar pedido</button>
    </div>
</form>

<div class="mt-6 space-y-4">
    @forelse ($requests as $item)
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-slate-950 px-2.5 py-1 text-xs font-black text-white">{{ $item->blood_type }}</span>
                        <span class="text-sm font-semibold text-slate-600">{{ $item->quantidade }} bolsas</span>
                    </div>
                    <p class="mt-2 text-sm text-slate-500">Urgência: <strong class="text-slate-700">{{ strtoupper($item->urgencia) }}</strong></p>
                </div>
                <span class="w-fit rounded-full {{ $item->status === 'ativo' ? 'bg-red-50 px-3 py-1 text-xs font-bold text-red-700' : 'bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600' }}">{{ strtoupper($item->status) }}</span>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-sm leading-6 text-slate-600">{{ $item->mensagem ?: 'Nenhuma mensagem complementar foi informada.' }}</p>
                @if ($item->responses->isNotEmpty())
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h3 class="text-sm font-black text-slate-900">Respostas de doadores</h3>
                        <div class="mt-3 space-y-2">
                            @foreach ($item->responses as $response)
                                <div class="flex flex-col gap-2 rounded-xl bg-slate-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-sm font-bold text-slate-800">{{ $response->user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ ucfirst($response->status) }}</p>
                                    </div>
                                    @if (in_array($response->status, ['interessado', 'confirmado'], true))
                                        <form method="POST" action="{{ route('chat.start') }}">@csrf
                                            <input type="hidden" name="donation_request_id" value="{{ $item->id }}">
                                            <input type="hidden" name="seller_user_id" value="{{ $response->user_id }}">
                                            <button class="min-h-10 rounded-lg border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:border-red-200 hover:text-red-700">Contactar doador</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($item->status === 'ativo')
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('hospital.emergencies.match', $item) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-700">Executar matching</a>
                        <form method="POST" action="{{ route('hospital.emergencies.close', $item) }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Encerrar pedido</button>
                        </form>
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
            <p class="text-lg font-black text-slate-900">Nenhuma emergência ativa</p>
            <p class="mt-1 text-sm text-slate-500">Quando existir um pedido hospitalar, ele aparecerá aqui.</p>
        </div>
    @endforelse
</div>

<div class="mt-5">{{ $requests->links() }}</div>
@endsection
