@extends('layouts.admin')

@section('title', 'Hospitais')
@section('page_title', 'Hospitais')

@section('content')
@if (session('status'))
    <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
@endif

<div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-5 py-3 text-left">Hospital</th>
                <th class="px-5 py-3 text-left">Tipo</th>
                <th class="px-5 py-3 text-left">Local</th>
                <th class="px-5 py-3 text-left">Status</th>
                <th class="px-5 py-3 text-left">Acoes</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hospitals as $hospital)
                <tr class="border-t border-gray-100">
                    <td class="px-5 py-3">
                        <p class="font-semibold text-gray-900">{{ $hospital->nome_oficial }}</p>
                        <p class="text-xs text-gray-500">{{ $hospital->user->name ?? '-' }} | {{ $hospital->user->email ?? '-' }}</p>
                    </td>
                    <td class="px-5 py-3">{{ ucfirst(str_replace('_', ' ', $hospital->tipo)) }}</td>
                    <td class="px-5 py-3">{{ $hospital->provincia }} / {{ $hospital->municipio }}</td>
                    <td class="px-5 py-3"><span class="px-2 py-1 rounded text-xs bg-gray-100">{{ strtoupper($hospital->status) }}</span></td>
                    <td class="px-5 py-3">
                        <div class="flex gap-2">
                            @if ($hospital->licenca_path && preg_match('/\A[A-Za-z0-9_-]+\.(pdf|jpe?g|png)\z/i', $hospital->licenca_path))
                                <a href="{{ route('admin.hospitals.license', $hospital) }}" class="px-3 py-1.5 rounded-lg border border-gray-300 text-gray-700 text-xs">Descarregar licença</a>
                            @elseif ($hospital->licenca_path)
                                <span class="px-3 py-1.5 text-xs text-gray-500">Licença antiga pendente de migração</span>
                            @endif
                            <form method="POST" action="{{ route('admin.hospitals.approve', $hospital) }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs">Aprovar</button></form>
                            <form method="POST" action="{{ route('admin.hospitals.reject', $hospital) }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs">Rejeitar</button></form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">Nenhum hospital cadastrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $hospitals->links() }}</div>
@endsection
