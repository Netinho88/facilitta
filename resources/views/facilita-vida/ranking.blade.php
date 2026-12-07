@extends('layouts.app')

@section('title', 'Ranking Provincial')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <section class="rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-600 to-blue-600 text-white p-6">
        <h1 class="text-3xl font-black">Top 10 Doadores por Provincia</h1>
        <p class="text-sm text-white/90 mt-2">Ranking baseado em Pontos Vida.</p>
    </section>

    <form method="GET" action="{{ route('facilita-vida.ranking') }}" class="bg-white rounded-xl border border-gray-100 p-4 flex gap-2 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700">Provincia</label>
            <select name="provincia" class="mt-1 px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Todas</option>
                @foreach ($provincias as $prov)
                    <option value="{{ $prov }}" @selected(($provincia ?? request('provincia')) === $prov)>{{ $prov }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-4 py-2 bg-brand text-white rounded-lg font-semibold">Filtrar</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left">Posicao</th>
                    <th class="px-4 py-3 text-left">Doador</th>
                    <th class="px-4 py-3 text-left">Provincia</th>
                    <th class="px-4 py-3 text-left">Nivel</th>
                    <th class="px-4 py-3 text-left">Pontos</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($donors as $index => $donor)
                    <tr class="border-t">
                        <td class="px-4 py-2 font-black">{{ $index + 1 }}</td>
                        <td class="px-4 py-2">{{ $donor->name }}</td>
                        <td class="px-4 py-2">{{ $donor->provincia ?: '-' }}</td>
                        <td class="px-4 py-2 uppercase">{{ $donor->nivel }}</td>
                        <td class="px-4 py-2 font-bold">{{ number_format($donor->total_pontos) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Sem dados para o ranking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
