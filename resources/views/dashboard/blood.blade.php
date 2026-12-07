@extends('layouts.app')

@section('title', 'Sangue')

@section('requires_location', '1')
@section('content')
@php
    $user = auth()->user();
    $donorStatus = $user?->is_donor ? 'Ativo' : 'Inativo';
    $bloodType = $user?->blood_type ?? 'Sem registo';
    $emergencyMode = $user?->disponivel_emergencia ? 'Disponível' : 'Não disponível';
@endphp

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <section class="overflow-hidden rounded-[28px] border border-red-100 bg-gradient-to-br from-red-600 via-red-500 to-red-700 text-white shadow-sm">
        <div class="grid gap-6 p-6 md:p-8 xl:grid-cols-[1.3fr_0.7fr] xl:items-center">
            <div class="space-y-5">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.2em] text-white/90">
                    <i data-lucide="droplet" class="h-3.5 w-3.5"></i>
                    Facilita Vida
                </span>

                <div>
                    <h1 class="text-3xl font-black tracking-tight md:text-4xl">Doe sangue. Ajude a salvar uma vida.</h1>
                    <p class="mt-3 max-w-xl text-sm text-red-50 md:text-base">
                        O Facilita ajuda a conectar quem precisa de sangue com pessoas disponíveis para doar, de forma clara e segura.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    @if (in_array($user?->type, ['user', 'needy'], true))
                        <a href="{{ route('blood.requests.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                            <i data-lucide="heart-pulse" class="h-4 w-4"></i>
                            Preciso de sangue
                        </a>
                    @endif
                    @unless ($user?->isHospital())
                        <a href="{{ route('facilita-vida.become-donor') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/5 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                            <i data-lucide="hand-heart" class="h-4 w-4"></i>
                            Quero ser doador
                        </a>
                    @endunless
                </div>
            </div>

            <div class="rounded-3xl border border-white/20 bg-white/10 p-5 backdrop-blur-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-red-100">Estado</p>
                <div class="mt-4 space-y-3">
                    <div class="rounded-2xl bg-white/10 p-3">
                        <p class="text-xs text-red-100">Perfil</p>
                        <p class="mt-1 text-xl font-black text-white">{{ $donorStatus }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-3">
                        <p class="text-xs text-red-100">Grupo</p>
                        <p class="mt-1 text-xl font-black text-white">{{ $bloodType }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-3">
                        <p class="text-xs text-red-100">Emergência</p>
                        <p class="mt-1 text-xl font-black text-white">{{ $emergencyMode }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
        @if (in_array($user?->type, ['user', 'needy'], true))
            <a href="{{ route('blood.requests.create') }}" class="group rounded-2xl border border-red-100 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-sm">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600 shadow-sm"><i data-lucide="heart-pulse" class="h-5 w-5"></i></span>
                <p class="mt-4 text-base font-bold text-slate-900">Pedir sangue</p><p class="mt-1 text-xs text-slate-600">Publicar necessidade</p>
            </a>
        @endif

        <a href="{{ route('blood.requests.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600 shadow-sm"><i data-lucide="activity" class="h-5 w-5"></i></span>
            <p class="mt-4 text-base font-bold text-slate-900">Emergências</p><p class="mt-1 text-xs text-slate-600">Ver pedidos ativos</p>
        </a>

        <a href="{{ route('facilita-vida.ranking') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="trophy" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Ranking</p>
            <p class="mt-1 text-xs text-slate-600">Doadores por região</p>
        </a>

        <a href="{{ route('facilita-vida.become-donor') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="hand-heart" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Quero doar</p>
            <p class="mt-1 text-xs text-slate-600">Ativar disponibilidade</p>
        </a>

        <a href="{{ route('hospital.pending') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="building-2" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Hospitais</p>
            <p class="mt-1 text-xs text-slate-600">Apoio institucional</p>
        </a>

        <a href="{{ route('facilita-vida.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700 shadow-sm">
                <i data-lucide="arrow-left" class="h-5 w-5"></i>
            </span>
            <p class="mt-4 text-base font-bold text-slate-900">Facilita Vida</p>
            <p class="mt-1 text-xs text-slate-600">Voltar ao centro</p>
        </a>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
        <section class="rounded-[28px] border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-red-600">Acompanhamento</p>
                    <h2 class="mt-2 text-xl font-black text-slate-900">Centro de atividades</h2>
                </div>
                <a href="{{ route('facilita-vida.become-donor') }}" class="text-sm font-bold text-red-600 transition hover:text-red-700">Editar perfil</a>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div class="rounded-2xl border border-red-100 bg-red-50 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-red-600 shadow-sm">
                            <i data-lucide="droplet" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-500">Tipo sanguíneo</p>
                            <p class="text-lg font-black text-slate-900">{{ $bloodType }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm">
                            <i data-lucide="shield-check" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-500">Disponibilidade</p>
                            <p class="text-lg font-black text-slate-900">{{ $emergencyMode }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm">
                            <i data-lucide="user-check" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-500">Perfil doador</p>
                            <p class="text-lg font-black text-slate-900">{{ $donorStatus }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm">
                            <i data-lucide="map-pin" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-500">Região</p>
                            <p class="text-lg font-black text-slate-900">{{ $user?->provincia ?? 'a definir' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="rounded-[28px] border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">Ações rápidas</p>
                <div class="mt-4 space-y-3">
                    <a href="{{ route('facilita-vida.become-donor') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                        <span class="font-semibold text-slate-900">Configurar doação</span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-500"></i>
                    </a>
                    <a href="{{ route('needy.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                        <span class="font-semibold text-slate-900">Pedidos urgentes</span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-500"></i>
                    </a>
                    <a href="{{ route('facilita-vida.ranking') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 transition hover:bg-slate-100">
                        <span class="font-semibold text-slate-900">Ranking provincial</span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-500"></i>
                    </a>
                </div>
            </section>

            <section class="rounded-[28px] bg-slate-900 p-5 text-white shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">Mensagem</p>
                <h3 class="mt-2 text-xl font-black">A solidariedade começa com um gesto simples.</h3>
                <p class="mt-2 text-sm text-slate-300">
                    Quando a disponibilidade e a compatibilidade estiverem alinhadas, o Facilita ajuda a conectar cada pessoa ao cuidado mais adequado.
                </p>
            </section>
        </aside>
    </div>

    <section class="mt-8">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Pedidos Recentes</h3>
            <a href="{{ route('blood.requests.index') }}" class="text-sm font-semibold text-red-600">Ver todos</a>
        </div>
        <div class="grid gap-6 md:grid-cols-2">
            @forelse($recentBloodRequests as $r)
                @php($urg = $r->urgencia === 'emergencia' ? 'Alta' : ($r->urgencia === 'urgente' ? 'Média' : 'Baixa'))
                <div class="bg-white rounded-2xl border border-slate-100 p-6 hover:shadow-lg transition-all group relative overflow-hidden">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 {{ $urg === 'Alta' ? 'bg-red-600' : ($urg === 'Média' ? 'bg-orange-500' : 'bg-green-500') }}"></div>

                    <div class="flex justify-between items-start mb-4 pl-2">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full uppercase {{ $urg === 'Alta' ? 'bg-red-50 text-red-600' : 'bg-orange-50 text-orange-600' }}">Urgência {{ $urg }}</span>
                            </div>
                            <h4 class="font-bold text-lg text-slate-900">{{ $r->hospital?->nome_oficial ?: 'Pedido de sangue da comunidade' }}</h4>
                            <p class="mt-1 text-sm text-slate-600">{{ $r->quantidade }} {{ $r->quantidade === 1 ? 'bolsa' : 'bolsas' }} · {{ $r->municipio ?: $r->hospital?->municipio }}, {{ $r->provincia ?: $r->hospital?->provincia }}</p>
                        </div>

                        <div class="flex flex-col items-center justify-center w-14 h-14 bg-red-50 rounded-2xl border border-red-100">
                            <span class="text-xs font-medium text-red-400">Tipo</span>
                            <span class="text-xl font-black text-red-600">{{ $r->blood_type }}</span>
                        </div>
                    </div>

                    <p class="mb-4 ml-2 text-xs text-slate-500">{{ $r->responses_count }} pessoa(s) manifestaram interesse</p>

                    <div class="pl-2">
                        <a href="{{ route('blood.requests.show', $r) }}" class="w-full inline-flex bg-white border-2 border-red-600 text-red-600 py-2.5 rounded-xl font-bold hover:bg-red-600 hover:text-white transition-all items-center justify-center gap-2">
                            <i data-lucide="droplet" class="w-4 h-4"></i> Ver emergência
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-2 bg-white rounded-2xl border border-slate-100 p-6 text-slate-600">Nenhum pedido de sangue ativo no momento.</div>
            @endforelse
        </div>
    </section>

</div>
@endsection
