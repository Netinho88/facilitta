@extends('layouts.admin')

@section('title', 'Empresas')
@section('page_title', 'Gestao de Empresas')

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100">
        <h2 class="font-bold text-gray-900">Empresas cadastradas</h2>
    </div>

    <div class="overflow-x-auto hidden md:block">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Responsavel</th>
                    <th class="text-left px-5 py-3 font-semibold">Empresa</th>
                    <th class="text-left px-5 py-3 font-semibold">Categoria</th>
                    <th class="text-left px-5 py-3 font-semibold">Contacto</th>
                    <th class="text-left px-5 py-3 font-semibold">Grupo sanguineo</th>
                    <th class="text-left px-5 py-3 font-semibold">Tipo da conta</th>
                    <th class="text-left px-5 py-3 font-semibold">Seguidores</th>
                    <th class="text-left px-5 py-3 font-semibold">Email</th>
                    <th class="text-left px-5 py-3 font-semibold">Acao</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($companies as $company)
                    <tr class="border-t border-gray-100">
                        <td class="px-5 py-3 text-gray-900">{{ $company->name }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ $company->company?->company_name ?? $company->company_name ?? '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ $company->company?->category?->name ?? $company->category ?? '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ trim(($company->phone_country_code ?? '') . ' ' . ($company->phone_number ?? '')) ?: '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ $company->blood_group ?? '-' }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ strtoupper($company->type ?? 'USER') }}</td>
                        <td class="px-5 py-3 text-gray-700">{{ number_format($company->followers_count ?? 0) }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $company->email }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.users.edit', $company) }}" class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-brand text-white hover:bg-orange-600">
                                Editar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-5 py-6 text-center text-gray-400">Nenhuma empresa encontrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden p-4 space-y-3">
        @forelse ($companies as $company)
            <div class="rounded-xl border border-gray-100 p-4 bg-white">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $company->company_name ?? '-' }}</p>
                        <p class="text-xs text-gray-500">{{ $company->email }}</p>
                    </div>
                    <a href="{{ route('admin.users.edit', $company) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand text-white">
                        Editar
                    </a>
                </div>
                <div class="mt-3 text-xs text-gray-600 flex flex-wrap gap-2">
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Resp: {{ $company->name }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Contato: {{ trim(($company->phone_country_code ?? '') . ' ' . ($company->phone_number ?? '')) ?: '-' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Grupo: {{ $company->blood_group ?? '-' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Tipo: {{ strtoupper($company->type ?? 'USER') }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Cat: {{ $company->company?->category?->name ?? $company->category ?? '-' }}</span>
                    <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Seg: {{ number_format($company->followers_count ?? 0) }}</span>
                </div>
            </div>
        @empty
            <div class="text-center text-sm text-gray-500">Nenhuma empresa encontrada.</div>
        @endforelse
    </div>

    <div class="p-5 border-t border-gray-100">
        {{ $companies->links() }}
    </div>
</div>
@endsection
