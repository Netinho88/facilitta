@extends('layouts.hospital')

@section('title', 'Logs')

@section('content')
<h1 class="text-2xl font-black mb-4">Logs de Atividade</h1>

<div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-2 text-left">Data</th>
                <th class="px-4 py-2 text-left">Acao</th>
                <th class="px-4 py-2 text-left">Usuario Relacionado</th>
                <th class="px-4 py-2 text-left">Descricao</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr class="border-t">
                    <td class="px-4 py-2">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2">{{ $log->acao }}</td>
                    <td class="px-4 py-2">{{ $log->relatedUser->name ?? '-' }}</td>
                    <td class="px-4 py-2">{{ $log->descricao ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Sem registros.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
