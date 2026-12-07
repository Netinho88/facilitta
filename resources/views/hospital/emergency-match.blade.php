@extends('layouts.hospital')

@section('title', 'Matching de doadores')

@section('content')
<section class="rounded-2xl bg-gradient-to-br from-slate-950 to-slate-800 p-5 text-white shadow-lg sm:p-6">
    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-300">Correspondência hospitalar</p>
    <h2 class="mt-2 text-2xl font-black">Matching de doadores</h2>
    <p class="mt-2 text-sm text-slate-300">Pedido #{{ $donationRequest->id }} · {{ $donationRequest->blood_type }} · {{ strtoupper($donationRequest->urgencia) }}</p>
</section>

<section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4">
        <h3 class="text-lg font-black text-slate-900">Doadores compatíveis</h3>
        <p class="mt-1 text-sm text-slate-500">Resultado gerado pela lógica existente do sistema.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3 font-bold">Doador</th>
                    <th class="px-5 py-3 font-bold">Grupo</th>
                    <th class="px-5 py-3 font-bold">Distância (km)</th>
                    <th class="px-5 py-3 font-bold">Disponibilidade</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($donors as $donor)
                    <tr class="transition hover:bg-slate-50">
                        <td class="px-5 py-4 font-semibold text-slate-900">Doador #{{ $donor->id }}</td>
                        <td class="px-5 py-4"><span class="rounded-lg bg-red-50 px-2.5 py-1 font-bold text-red-700">{{ $donor->blood_type }}</span></td>
                        <td class="px-5 py-4 text-slate-600">{{ number_format($donor->matching_distance_km, 2) }}</td>
                        <td class="px-5 py-4">
                            <span class="rounded-full {{ $donor->disponivel_emergencia ? 'bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700' : 'bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600' }}">
                                {{ $donor->disponivel_emergencia ? 'Disponível' : 'Indisponível' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center">
                            <p class="font-bold text-slate-900">Nenhum doador compatível encontrado</p>
                            <p class="mt-1 text-sm text-slate-500">Não há resultado disponível para este pedido.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
