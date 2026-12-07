@extends('layouts.hospital')

@section('title', 'Especialistas')

@section('content')
<h1 class="text-2xl font-black mb-4">Gestao de Especialistas</h1>

<form method="POST" action="{{ route('hospital.specialists.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 grid md:grid-cols-2 gap-3">
    @csrf
    <input name="nome" placeholder="Nome" class="px-3 py-2 border rounded-lg">
    <input name="especialidade" placeholder="Especialidade" class="px-3 py-2 border rounded-lg">
    <input name="numero_ordem_profissional" placeholder="Numero ordem profissional" class="px-3 py-2 border rounded-lg">
    <input name="foto" type="file" class="px-3 py-2 border rounded-lg">
    <input name="horario_inicio" type="time" class="px-3 py-2 border rounded-lg">
    <input name="horario_fim" type="time" class="px-3 py-2 border rounded-lg">
    <div class="md:col-span-2">
        <textarea name="biografia" rows="2" placeholder="Biografia" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>
    <div class="md:col-span-2 flex gap-2 flex-wrap text-sm">
        @foreach (['seg','ter','qua','qui','sex','sab','dom'] as $dia)
            <label class="inline-flex items-center gap-1 px-2 py-1 border rounded-lg"><input type="checkbox" name="dias_disponiveis[]" value="{{ $dia }}"> {{ strtoupper($dia) }}</label>
        @endforeach
    </div>
    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="ativo" value="1" checked> Ativo</label>
    <div class="md:col-span-2"><button class="px-4 py-2 bg-slate-900 text-white rounded-lg">Criar Especialista</button></div>
</form>

<div class="space-y-3">
    @foreach ($specialists as $specialist)
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-bold">{{ $specialist->nome }}</p>
                    <p class="text-sm text-slate-600">{{ $specialist->especialidade }} @if($specialist->numero_ordem_profissional)- {{ $specialist->numero_ordem_profissional }} @endif</p>
                    <p class="text-xs text-slate-500 mt-1">Disponibilidade: {{ implode(', ', $specialist->dias_disponiveis ?? []) ?: '-' }} | {{ $specialist->horario_inicio }} - {{ $specialist->horario_fim }}</p>
                </div>
                <span class="px-2 py-1 rounded text-xs {{ $specialist->ativo ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $specialist->ativo ? 'Ativo' : 'Inativo' }}</span>
            </div>
            <div class="mt-3 flex gap-2">
                <form method="POST" action="{{ route('hospital.specialists.toggle', $specialist) }}">@csrf<button class="px-3 py-1.5 border rounded-lg text-sm">Ativar/Desativar</button></form>
                <form method="POST" action="{{ route('hospital.specialists.destroy', $specialist) }}">@csrf @method('DELETE')<button class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg text-sm">Remover</button></form>
            </div>
        </div>
    @endforeach
</div>

<div class="mt-4">{{ $specialists->links() }}</div>
@endsection
