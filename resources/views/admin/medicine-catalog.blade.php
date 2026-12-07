@extends('layouts.admin')
@section('title', 'Catálogo global de medicamentos')
@section('page_title', 'Catálogo global de medicamentos')
@section('content')
<div class="space-y-5">
    @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.medicines.store') }}" class="grid gap-3 rounded-2xl border bg-white p-5 md:grid-cols-4">@csrf
        <h2 class="font-black md:col-span-4">Adicionar medicamento ao catálogo global</h2>
        <input name="catalog_code" value="{{ old('catalog_code') }}" required maxlength="80" placeholder="Código único" class="rounded-lg border-gray-300">
        <input name="name" value="{{ old('name') }}" required placeholder="Nome do medicamento" class="rounded-lg border-gray-300">
        <input name="active_ingredient" value="{{ old('active_ingredient') }}" placeholder="Princípio ativo" class="rounded-lg border-gray-300">
        <input name="strength" value="{{ old('strength') }}" placeholder="Dosagem/concentração" class="rounded-lg border-gray-300">
        <input name="dosage_form" value="{{ old('dosage_form') }}" placeholder="Forma (comprimido, xarope...)" class="rounded-lg border-gray-300">
        <input name="presentation" value="{{ old('presentation') }}" placeholder="Apresentação/embalagem" class="rounded-lg border-gray-300">
        <input name="manufacturer" value="{{ old('manufacturer') }}" placeholder="Fabricante" class="rounded-lg border-gray-300">
        <button class="rounded-lg bg-brand px-4 py-2 font-bold text-white">Adicionar</button>
    </form>
    <form method="GET" class="flex gap-2"><input name="q" value="{{ $search }}" placeholder="Pesquisar código, nome ou princípio ativo" class="flex-1 rounded-lg border-gray-300"><button class="rounded-lg border px-4 py-2 font-bold">Pesquisar</button></form>
    <div class="overflow-x-auto rounded-2xl border bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-slate-500"><tr><th class="p-3">Código</th><th class="p-3">Medicamento</th><th class="p-3">Princípio ativo</th><th class="p-3">Concentração e forma</th><th class="p-3">Estado</th><th class="p-3">Ação</th></tr></thead><tbody>
    @forelse ($medicines as $medicine)
        <tr class="border-t"><td class="p-3 font-mono">{{ $medicine->catalog_code }}</td><td class="p-3">{{ $medicine->name }}<span class="block text-xs text-slate-500">{{ $medicine->presentation }}</span></td><td class="p-3">{{ $medicine->active_ingredient ?: '—' }}</td><td class="p-3">{{ $medicine->strength }} · {{ $medicine->dosage_form }}</td><td class="p-3">{{ $medicine->is_active ? 'Ativo' : 'Inativo' }}</td><td class="space-y-2 p-3"><form method="POST" action="{{ route('admin.medicines.toggle', $medicine) }}">@csrf @method('PATCH')<button class="font-bold text-brand">{{ $medicine->is_active ? 'Desativar' : 'Ativar' }}</button></form><details><summary class="cursor-pointer text-xs font-semibold">Editar dados</summary><form method="POST" action="{{ route('admin.medicines.update', $medicine) }}" class="mt-2 grid min-w-64 gap-2">@csrf @method('PUT')<input name="catalog_code" value="{{ $medicine->catalog_code }}" required class="rounded border-gray-300 text-xs"><input name="name" value="{{ $medicine->name }}" required class="rounded border-gray-300 text-xs"><input name="active_ingredient" value="{{ $medicine->active_ingredient }}" placeholder="Princípio ativo" class="rounded border-gray-300 text-xs"><input name="strength" value="{{ $medicine->strength }}" placeholder="Concentração" class="rounded border-gray-300 text-xs"><input name="dosage_form" value="{{ $medicine->dosage_form }}" placeholder="Forma" class="rounded border-gray-300 text-xs"><input name="presentation" value="{{ $medicine->presentation }}" placeholder="Apresentação" class="rounded border-gray-300 text-xs"><input name="manufacturer" value="{{ $medicine->manufacturer }}" placeholder="Fabricante" class="rounded border-gray-300 text-xs"><button class="rounded bg-slate-800 px-2 py-1 text-xs font-bold text-white">Guardar</button></form></details></td></tr>
    @empty<tr><td colspan="6" class="p-6 text-center text-slate-500">Nenhum medicamento encontrado.</td></tr>@endforelse
    </tbody></table></div>{{ $medicines->links() }}
</div>
@endsection
