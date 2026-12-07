@extends('layouts.hospital')

@section('title', 'Grupos sanguíneos')

@section('content')
<section class="mb-6">
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-600">Consulta de doadores</p>
    <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">Grupos sanguíneos</h2>
    <p class="mt-1 text-sm text-slate-500">Necessidades ativas do hospital e doadores disponíveis conforme as permissões existentes.</p>
</section>

<form method="GET" class="mb-4 flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center">
    <label class="text-sm font-semibold text-slate-600" for="blood_group">Filtrar por grupo</label>
    <select id="blood_group" name="blood_group" class="min-w-0 flex-1 rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">
        <option value="">Todos os grupos</option>
        @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group)
            <option value="{{ $group }}" {{ $bloodGroupFilter === $group ? 'selected' : '' }}>{{ $group }}</option>
        @endforeach
    </select>
    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700">Filtrar</button>
</form>

<section class="mb-6 overflow-hidden rounded-2xl border border-red-100 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-red-100 bg-red-50/70 px-5 py-4">
        <div>
            <h3 class="text-lg font-black text-slate-950">Necessidades de sangue</h3>
            <p class="mt-1 text-sm text-slate-600">Pedidos ativos registados por este hospital.</p>
        </div>
        <a href="{{ route('hospital.emergencies.index') }}" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-red-700">Gerir pedidos</a>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse ($bloodRequests as $bloodRequest)
            <article class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="rounded-lg bg-red-100 px-3 py-1.5 text-lg font-black text-red-800">{{ $bloodRequest->blood_type }}</span>
                    <div>
                        <p class="font-bold text-slate-900">Necessário: {{ $bloodRequest->quantidade }} {{ $bloodRequest->quantidade === 1 ? 'bolsa' : 'bolsas' }}</p>
                        <p class="mt-1 text-xs text-slate-500">Pedido #{{ $bloodRequest->id }} · {{ $bloodRequest->created_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $bloodRequest->urgencia === 'emergencia' ? 'bg-red-100 text-red-800' : ($bloodRequest->urgencia === 'urgente' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                        {{ ucfirst($bloodRequest->urgencia) }}
                    </span>
                </div>
                <a href="{{ route('hospital.emergencies.match', $bloodRequest) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-700">Ver doadores compatíveis</a>
            </article>
        @empty
            <div class="px-5 py-10 text-center">
                <p class="font-bold text-slate-900">Nenhuma necessidade ativa para este grupo</p>
                <p class="mt-1 text-sm text-slate-500">Os pedidos abertos pelo hospital aparecerão aqui.</p>
            </div>
        @endforelse
    </div>
</section>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3 font-bold">Doador</th>
                    <th class="px-5 py-3 font-bold">Grupo</th>
                    <th class="px-5 py-3 font-bold">Disponibilidade</th>
                    <th class="px-5 py-3 font-bold">Ação</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr class="transition hover:bg-slate-50">
                        <td class="px-5 py-4 font-semibold text-slate-900">Doador #{{ $user->id }}</td>
                        <td class="px-5 py-4"><span class="rounded-lg bg-red-50 px-2.5 py-1 font-bold text-red-700">{{ $user->blood_type }}</span></td>
                        <td class="px-5 py-4">
                            <span class="rounded-full {{ $user->disponivel_emergencia ? 'bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700' : 'bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600' }}">
                                {{ $user->disponivel_emergencia ? 'Disponível' : 'Indisponível' }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <form method="POST" action="{{ route('chat.start') }}">
                                @csrf
                                <input type="hidden" name="hospital_donor_user_id" value="{{ $user->id }}">
                                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-red-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-300 focus:ring-offset-2">
                                    Enviar mensagem
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center">
                            <p class="font-bold text-slate-900">Nenhum registro autorizado</p>
                            <p class="mt-1 text-sm text-slate-500">Não há doadores com permissão para esta consulta.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="mt-5">{{ $users->links() }}</div>
@endsection
