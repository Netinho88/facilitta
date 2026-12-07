@extends('layouts.hospital')

@section('title', 'Teleconsultas')

@section('content')
<h1 class="text-2xl font-black mb-4">Teleconsultas</h1>

<form method="POST" action="{{ route('hospital.teleconsultations.store') }}" class="bg-white border border-slate-200 rounded-xl p-4 mb-5 grid md:grid-cols-2 gap-3">
    @csrf
    <input type="number" name="user_id" min="1" placeholder="ID do usuario" class="px-3 py-2 border rounded-lg">
    <input type="number" name="specialist_id" min="1" placeholder="ID do especialista (opcional)" class="px-3 py-2 border rounded-lg">
    <input type="date" name="data" class="px-3 py-2 border rounded-lg">
    <input type="time" name="hora" class="px-3 py-2 border rounded-lg">
    <input type="url" name="link_sessao" placeholder="https://..." class="px-3 py-2 border rounded-lg md:col-span-2">
    <button class="px-4 py-2 bg-slate-900 text-white rounded-lg md:col-span-2">Salvar Teleconsulta</button>
</form>

<div class="space-y-3">
    @foreach ($teleconsultations as $item)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-start justify-between">
                <div>
                    <p class="font-bold">{{ $item->user->name ?? 'Usuario' }}</p>
                    <p class="text-sm text-slate-600">{{ $item->data?->format('d/m/Y') }} {{ $item->hora }} | {{ $item->specialist->nome ?? 'Sem especialista' }}</p>
                    @if($item->link_sessao)<a href="{{ $item->link_sessao }}" target="_blank" class="text-sm text-blue-600">Abrir link da sessao</a>@endif
                </div>
                <span class="text-xs px-2 py-1 rounded bg-slate-200 text-slate-700">{{ strtoupper($item->status) }}</span>
            </div>

            <form method="POST" action="{{ route('hospital.teleconsultations.update', $item) }}" class="mt-3 flex gap-2">
                @csrf
                @method('PUT')
                <select name="status" class="px-3 py-2 border rounded-lg text-sm">
                    <option value="pendente">Pendente</option>
                    <option value="confirmado">Confirmado</option>
                    <option value="concluido">Concluido</option>
                    <option value="cancelado">Cancelado</option>
                </select>
                <input type="url" name="link_sessao" value="{{ $item->link_sessao }}" class="px-3 py-2 border rounded-lg text-sm flex-1" placeholder="https://...">
                <button class="px-3 py-2 bg-slate-900 text-white rounded-lg text-sm">Atualizar</button>
            </form>
        </div>
    @endforeach
</div>

<div class="mt-4">{{ $teleconsultations->links() }}</div>
@endsection
