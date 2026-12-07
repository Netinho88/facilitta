@extends('layouts.admin')

@section('title', 'Usuarios')
@section('page_title', 'Gestao de Usuarios')

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex items-center justify-between">
        <h2 class="font-bold text-gray-900">Lista de usuarios</h2>
    </div>

    <div class="overflow-x-auto hidden md:block">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Nome</th>
                    <th class="text-left px-5 py-3 font-semibold">Email</th>
                    <th class="text-left px-5 py-3 font-semibold">Contacto</th>
                    <th class="text-left px-5 py-3 font-semibold">Grupo sanguineo</th>
                    <th class="text-left px-5 py-3 font-semibold">Tipo</th>
                    <th class="text-left px-5 py-3 font-semibold">Empresa vinculada</th>
                    <th class="text-left px-5 py-3 font-semibold">Google</th>
                    <th class="text-left px-5 py-3 font-semibold">Seguidores</th>
                    <th class="text-left px-5 py-3 font-semibold">Criado em</th>
                    <th class="text-left px-5 py-3 font-semibold">Acao</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-t border-gray-100">
                        <td class="px-5 py-3 text-gray-900">{{ $user->name }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $user->email }}</td>
                        <td class="px-5 py-3 text-gray-700">
                            {{ trim(($user->phone_country_code ?? '') . ' ' . ($user->phone_number ?? '')) ?: '-' }}
                        </td>
                        <td class="px-5 py-3 text-gray-700">{{ $user->blood_group ?? '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">
                            <span class="capitalize">{{ $user->type ?? 'user' }}</span>
                            @if ($user->is_admin)
                                <span class="ml-2 px-2 py-0.5 rounded-md text-xs font-bold bg-orange-50 text-brand border border-orange-100">
                                    {{ strtoupper($user->admin_level === 'super' ? 'GERAL' : ($user->admin_level === 'full' ? 'ADMIN FULL' : 'ADMIN LIMITADO')) }}
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-gray-700">{{ $user->company?->company_name ? 'Sim' : 'Nao' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ $user->google_id ? 'Sim' : 'Nao' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ number_format($user->followers_count ?? 0) }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ optional($user->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.users.edit', $user) }}" class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-brand text-white hover:bg-orange-600">
                                Editar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-5 py-6 text-center text-gray-400">Nenhum usuario encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden p-4 space-y-3">
        @forelse ($users as $user)
            <div class="rounded-xl border border-gray-100 p-4 bg-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $user->email }}</p>
                    </div>
                    <a href="{{ route('admin.users.edit', $user) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand text-white">
                        Editar
                    </a>
                </div>
                <div class="mt-3 text-xs text-gray-600 flex flex-wrap gap-2">
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Contato: {{ trim(($user->phone_country_code ?? '') . ' ' . ($user->phone_number ?? '')) ?: '-' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Grupo: {{ $user->blood_group ?? '-' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">{{ strtoupper($user->type ?? 'USER') }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Empresa: {{ $user->company?->company_name ? 'Sim' : 'Nao' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Google: {{ $user->google_id ? 'Sim' : 'Nao' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Seg: {{ number_format($user->followers_count ?? 0) }}</span>
                    @if ($user->is_admin)
                        <span class="px-2 py-1 rounded-lg bg-orange-50 text-brand border border-orange-100">
                            {{ strtoupper($user->admin_level === 'super' ? 'GERAL' : ($user->admin_level === 'full' ? 'ADMIN FULL' : 'ADMIN LIMITADO')) }}
                        </span>
                    @endif
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">{{ optional($user->created_at)->format('d/m/Y H:i') }}</span>
                </div>
            </div>
        @empty
            <div class="text-center text-sm text-gray-500">Nenhum usuario encontrado.</div>
        @endforelse
    </div>

    <div class="p-5 border-t border-gray-100">
        {{ $users->links() }}
    </div>
</div>
@endsection
