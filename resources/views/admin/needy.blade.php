@extends('layouts.admin')

@section('title', 'Necessitados')
@section('page_title', 'Gestao de Necessitados')

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100">
        <h2 class="font-bold text-gray-900">Perfis necessitados</h2>
    </div>

    <div class="overflow-x-auto hidden md:block">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Nome</th>
                    <th class="text-left px-5 py-3 font-semibold">Email</th>
                    <th class="text-left px-5 py-3 font-semibold">Contacto</th>
                    <th class="text-left px-5 py-3 font-semibold">Grupo sanguineo</th>
                    <th class="text-left px-5 py-3 font-semibold">Seguidores</th>
                    <th class="text-left px-5 py-3 font-semibold">Descricao</th>
                    <th class="text-left px-5 py-3 font-semibold">Acao</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($needyUsers as $person)
                    <tr class="border-t border-gray-100 align-top">
                        <td class="px-5 py-3 text-gray-900">{{ $person->name }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $person->email }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ trim(($person->phone_country_code ?? '') . ' ' . ($person->phone_number ?? '')) ?: '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ $person->blood_group ?? '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ number_format($person->followers_count ?? 0) }}</td>
                        <td class="px-5 py-3 text-gray-700 max-w-md">{{ $person->description ?? '-' }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.users.edit', $person) }}" class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-brand text-white hover:bg-orange-600">
                                Editar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-6 text-center text-gray-400">Nenhum perfil necessitado encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden p-4 space-y-3">
        @forelse ($needyUsers as $person)
            <div class="rounded-xl border border-gray-100 p-4 bg-white">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $person->name }}</p>
                        <p class="text-xs text-gray-500">{{ $person->email }}</p>
                    </div>
                    <a href="{{ route('admin.users.edit', $person) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand text-white">
                        Editar
                    </a>
                </div>
                <div class="mt-3 text-xs text-gray-600 space-y-1">
                    <p>Contato: {{ trim(($person->phone_country_code ?? '') . ' ' . ($person->phone_number ?? '')) ?: '-' }}</p>
                    <p>Grupo: {{ $person->blood_group ?? '-' }}</p>
                    <p>Seguidores: {{ number_format($person->followers_count ?? 0) }}</p>
                    <p class="text-gray-500">{{ $person->description ?? '-' }}</p>
                </div>
            </div>
        @empty
            <div class="text-center text-sm text-gray-500">Nenhum perfil necessitado encontrado.</div>
        @endforelse
    </div>

    <div class="p-5 border-t border-gray-100">
        {{ $needyUsers->links() }}
    </div>
</div>
@endsection
