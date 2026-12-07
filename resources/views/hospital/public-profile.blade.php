@extends('layouts.public')

@section('title', $hospital->nome_oficial)

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
    @if (session('status'))
        <p class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>
    @endif
    <a href="{{ route('hospitals.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:border-red-200 hover:text-red-700">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>Voltar à lista de hospitais
    </a>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="h-44 bg-gradient-to-r from-slate-100 to-slate-200 {{ $hospital->foto_capa ? 'bg-cover bg-center' : '' }}" @if($hospital->foto_capa) style="background-image:url('{{ asset('storage/'.$hospital->foto_capa) }}');" @endif></div>
        <div class="p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    @if ($hospital->logotipo)
                        <img src="{{ asset('storage/'.$hospital->logotipo) }}" class="h-full w-full object-cover" alt="Logo de {{ $hospital->nome_oficial }}">
                    @else
                        <span class="text-3xl font-black text-red-600">+</span>
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-600">Perfil público</p>
                    <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">{{ $hospital->nome_oficial }}</h1>
                    <p class="mt-1 text-sm font-medium text-slate-500">{{ ucfirst(str_replace('_', ' ', $hospital->tipo)) }} · {{ $hospital->provincia }}, {{ $hospital->municipio }}</p>
                </div>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach ([
                    ['Horário', $hospital->horario_funcionamento ?: 'Não informado'],
                    ['Atendimento 24h', $hospital->atendimento_24h ? 'Sim' : 'Não'],
                    ['Aceita seguro', $hospital->aceita_seguro ? 'Sim' : 'Não'],
                ] as [$label, $value])
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                        <p class="mt-1 text-sm font-bold text-slate-700">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-sm leading-6 text-slate-600">{{ $hospital->descricao_institucional ?: 'Nenhuma descrição institucional foi disponibilizada.' }}</p>
        </div>
    </section>

    <section class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="active-blood-requests-title">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-red-600">Ajude quem precisa</p>
                <h2 id="active-blood-requests-title" class="mt-1 text-xl font-black text-slate-950">Necessidades de sangue ativas</h2>
                <p class="mt-1 text-sm text-slate-500">Pedidos operacionais publicados pelo hospital, sem dados de pacientes.</p>
            </div>
            <span class="rounded-full bg-red-50 px-3 py-1 text-sm font-black text-red-700">{{ $activeBloodRequests->count() }}</span>
        </div>
        <div class="mt-4 space-y-3">
            @forelse ($activeBloodRequests as $bloodRequest)
                @php($response = $bloodRequest->responses->first())
                <article id="blood-request-{{ $bloodRequest->id }}" class="scroll-mt-24 rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-slate-950 px-3 py-1 text-sm font-black text-white">{{ $bloodRequest->blood_type }}</span>
                        <span class="rounded-full {{ $bloodRequest->urgencia === 'emergencia' ? 'bg-red-100 text-red-800' : ($bloodRequest->urgencia === 'urgente' ? 'bg-orange-100 text-orange-800' : 'bg-slate-100 text-slate-700') }} px-3 py-1 text-xs font-bold">{{ strtoupper($bloodRequest->urgencia) }}</span>
                        <span class="text-sm text-slate-600">{{ $bloodRequest->quantidade }} {{ $bloodRequest->quantidade === 1 ? 'unidade solicitada' : 'unidades solicitadas' }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-800">Necessidade de sangue do Hospital</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $hospital->municipio }}, {{ $hospital->provincia }}</p>
                    <a href="{{ route('blood.requests.show', $bloodRequest) }}" class="mt-3 inline-flex min-h-10 items-center text-sm font-bold text-red-700 hover:text-red-800">Ver emergência →</a>
                    @auth
                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($response && in_array($response->status, ['interessado', 'confirmado'], true))
                                <span class="inline-flex min-h-11 items-center rounded-xl bg-emerald-50 px-4 text-sm font-bold text-emerald-800">{{ $response->status === 'interessado' ? 'Interesse registado' : 'Resposta confirmada' }}</span>
                                <form method="POST" action="{{ route('chat.start') }}">@csrf
                                    <input type="hidden" name="donation_request_id" value="{{ $bloodRequest->id }}">
                                    <button class="min-h-11 rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700">Enviar mensagem ao hospital</button>
                                </form>
                            @elseif (auth()->user()->is_donor && auth()->user()->disponivel_emergencia)
                                <form method="POST" action="{{ route('facilita-vida.emergencies.response', $bloodRequest) }}">@csrf
                                    <button class="min-h-11 rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700">Quero ajudar</button>
                                </form>
                            @else
                                <a href="{{ route('facilita-vida.become-donor') }}" class="inline-flex min-h-11 items-center rounded-xl border border-red-200 px-4 text-sm font-bold text-red-700">Configurar perfil de doador</a>
                            @endif
                        </div>
                    @endauth
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Este hospital não tem necessidades de sangue ativas neste momento.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-red-600">Equipe</p>
                <h2 class="mt-1 text-xl font-black text-slate-950">Especialidades e especialistas</h2>
            </div>
            @auth
                <a href="{{ route('hospital.appointments.create', $hospital->id) }}" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">Agendar consulta</a>
            @endauth
        </div>
        <div class="mt-5 grid gap-3 md:grid-cols-2">
            @forelse ($specialists as $specialist)
                <article class="rounded-xl border border-slate-200 p-4 transition hover:border-red-100 hover:bg-red-50/30">
                    <p class="font-black text-slate-900">{{ $specialist->nome }}</p>
                    <p class="mt-1 text-sm font-semibold text-red-600">{{ $specialist->especialidade }}</p>
                    <p class="mt-2 text-xs text-slate-500">Disponibilidade: {{ implode(', ', $specialist->dias_disponiveis ?? []) ?: '-' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $specialist->horario_inicio }} - {{ $specialist->horario_fim }}</p>
                </article>
            @empty
                <p class="text-sm text-slate-500 md:col-span-2">Nenhum especialista foi disponibilizado.</p>
            @endforelse
        </div>
    </section>

</div>
@endsection
