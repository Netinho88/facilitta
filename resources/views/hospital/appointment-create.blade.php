@extends('layouts.app')

@section('title', 'Agendar Consulta')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-black mb-4">Agendar Consulta - {{ $hospital->nome_oficial }}</h1>

    <form method="POST" action="{{ route('hospital.appointments.store', $hospital->id) }}" class="bg-white rounded-xl border border-gray-100 p-5 grid gap-3">
        @csrf
        <select name="specialist_id" class="px-3 py-2 border rounded-lg">
            <option value="">Sem preferencia</option>
            @foreach ($specialists as $specialist)
                <option value="{{ $specialist->id }}">{{ $specialist->nome }} - {{ $specialist->especialidade }}</option>
            @endforeach
        </select>
        <input type="date" name="data" class="px-3 py-2 border rounded-lg" required>
        <input type="time" name="hora" class="px-3 py-2 border rounded-lg" required>
        <textarea name="motivo" rows="3" class="px-3 py-2 border rounded-lg" placeholder="Motivo da consulta"></textarea>
        <button class="px-4 py-2 bg-slate-900 text-white rounded-lg">Enviar Solicitacao</button>
    </form>
</div>
@endsection
