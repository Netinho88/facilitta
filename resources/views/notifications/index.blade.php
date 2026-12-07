@extends('layouts.app')

@section('title', 'Notificações')

@section('content')
<div class="mx-auto max-w-4xl space-y-5 px-4 py-6 sm:px-6">
    <header class="rounded-3xl bg-gradient-to-r from-red-700 to-rose-600 p-6 text-white shadow-sm sm:p-8">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-white/75">Central de emergências</p>
        <h1 class="mt-1 text-3xl font-black">Notificações</h1>
        <p class="mt-2 text-sm text-white/90">{{ $unreadCount }} não lida(s)</p>
    </header>
    @if (session('status'))<p class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>@endif

    <nav class="flex flex-wrap gap-2" aria-label="Filtrar notificações">
        @foreach ([['todas','Todas'],['sangue','🩸 Sangue'],['ajuda','❤️ Ajuda']] as [$value,$label])
            <a href="{{ route('notifications.index', $value === 'todas' ? [] : ['tipo' => $value]) }}" class="inline-flex min-h-10 items-center rounded-xl px-4 text-sm font-bold {{ $filter === $value ? 'bg-red-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-red-200 hover:text-red-700' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <section class="space-y-3">
        @forelse ($notifications as $notification)
            @php($kind = $notification->data['kind'] ?? 'system')
            @php($isBlood = in_array($kind, ['blood_request', 'blood_request_matched', 'donation_response'], true))
            @php($isHelp = in_array($kind, ['needy_request', 'needy_response', 'needy_financial'], true))
            <a href="{{ route('notifications.open', $notification->id) }}" class="flex flex-col gap-4 rounded-2xl border {{ $notification->read_at ? 'border-slate-200 bg-white' : 'border-red-200 bg-red-50/60' }} p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:flex-row sm:items-center sm:justify-between">
                <div class="flex gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $isBlood ? 'bg-red-100' : 'bg-rose-100' }} text-xl" aria-hidden="true">{{ $isHelp ? '❤️' : ($isBlood ? '🩸' : '🔔') }}</span>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-[.14em] {{ $isHelp ? 'text-rose-700' : 'text-red-700' }}">{{ $isHelp ? 'Pedido de ajuda' : ($isBlood ? 'Emergência de sangue' : 'Notificação') }}</p>
                        <h2 class="mt-1 font-black text-slate-900">{{ $notification->data['title'] ?? 'Notificação' }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }} · {{ $notification->read_at ? 'Lida' : 'Não lida' }}</p>
                    </div>
                </div>
                <span class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white">{{ $isHelp ? 'Ver pedido de ajuda' : ($isBlood ? 'Ver emergência' : 'Abrir') }}</span>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <div class="text-4xl" aria-hidden="true">🔔</div>
                <h2 class="mt-3 text-lg font-black text-slate-900">{{ $filter === 'todas' ? 'Ainda não há notificações' : 'Nenhuma notificação nesta categoria' }}</h2>
                <p class="mt-1 text-sm text-slate-500">Quando houver uma necessidade relevante, ela aparecerá aqui.</p>
            </div>
        @endforelse
    </section>
    {{ $notifications->links() }}
</div>
@endsection
