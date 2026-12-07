@extends('layouts.app')
@section('title', 'Publicar pedido de ajuda')
@section('content')
<div class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6"><a href="{{ route('needy.index') }}" class="text-sm font-bold text-slate-600">← Voltar à solidariedade</a><header class="rounded-3xl bg-gradient-to-r from-red-700 to-rose-600 p-6 text-white"><h1 class="text-3xl font-black">Preciso de ajuda</h1><p class="mt-2 text-sm">Descreve a necessidade sem incluir telefone, email, endereço, documentos ou dados médicos.</p></header>
@if($errors->any())<div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form method="POST" action="{{ route('needy.requests.store') }}" class="grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">@csrf
<label class="text-sm font-bold">Categoria<select required name="category" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-3 font-normal">@foreach(['Alimentacao','Saude','Roupas','Abrigo','Educacao','Outro'] as $item)<option value="{{ $item }}" {{ old('category') === $item ? 'selected' : '' }}>{{ $item }}</option>@endforeach</select></label>
<label class="text-sm font-bold">Urgência<select required name="urgency" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-3 font-normal"><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></label>
<label class="text-sm font-bold sm:col-span-2">Título<input required maxlength="140" name="title" value="{{ old('title') }}" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-3 font-normal"></label>
<label class="text-sm font-bold sm:col-span-2">Descrição pública<textarea required minlength="20" maxlength="3000" name="description" rows="5" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-3 font-normal">{{ old('description') }}</textarea><span class="font-normal text-slate-500">Este texto será visível para ajudar a decidir. Não inclua dados pessoais.</span></label>
<label class="text-sm font-bold">Província<input required maxlength="120" name="provincia" value="{{ old('provincia', auth()->user()->provincia) }}" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-3 font-normal"></label>
<label class="text-sm font-bold">Município<input required maxlength="120" name="municipio" value="{{ old('municipio') }}" class="mt-1 w-full rounded-xl border-slate-200 px-3 py-3 font-normal"></label>
<button class="min-h-12 rounded-xl bg-red-600 px-5 text-sm font-black text-white sm:col-span-2">Publicar pedido</button></form></div>
@endsection
