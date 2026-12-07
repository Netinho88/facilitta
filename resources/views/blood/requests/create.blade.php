@extends('layouts.app')

@section('title', 'Preciso de sangue')

@section('content')
<div class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6">
    <a href="{{ route('blood.index') }}" class="inline-flex min-h-10 items-center text-sm font-bold text-slate-600 hover:text-red-700">← Voltar ao módulo de sangue</a>
    <header class="rounded-3xl bg-gradient-to-r from-red-700 to-rose-600 p-6 text-white sm:p-8">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-white/75">Pedido da comunidade</p>
        <h1 class="mt-2 text-3xl font-black">Preciso de sangue</h1>
        <p class="mt-2 max-w-xl text-sm leading-6 text-white/90">Partilhamos apenas o grupo necessário, urgência e região aproximada. A mensagem e as coordenadas ficam privadas.</p>
    </header>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-bold">Revê os dados do pedido</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('blood.requests.store') }}" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
        @csrf
        <label class="space-y-1.5 text-sm font-bold text-slate-700">Grupo sanguíneo necessário
            <select name="blood_type" required class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
                <option value="">Seleciona o grupo</option>
                @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group)
                    <option value="{{ $group }}" @selected(old('blood_type') === $group)>{{ $group }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1.5 text-sm font-bold text-slate-700">Quantidade (bolsas)
            <input type="number" name="quantidade" min="1" max="20" required value="{{ old('quantidade', 1) }}" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
        </label>
        <label class="space-y-1.5 text-sm font-bold text-slate-700">Urgência
            <select name="urgencia" required class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
                <option value="normal" @selected(old('urgencia') === 'normal')>Normal</option>
                <option value="urgente" @selected(old('urgencia', 'urgente') === 'urgente')>Alta</option>
                <option value="emergencia" @selected(old('urgencia') === 'emergencia')>Emergência</option>
            </select>
        </label>
        <label class="space-y-1.5 text-sm font-bold text-slate-700">Província
            <input name="provincia" maxlength="120" required value="{{ old('provincia', $user->provincia) }}" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
        </label>
        <label class="space-y-1.5 text-sm font-bold text-slate-700">Município
            <input name="municipio" maxlength="120" required value="{{ old('municipio') }}" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
        </label>
        <label class="space-y-1.5 text-sm font-bold text-slate-700 sm:col-span-2">Mensagem adicional <span class="font-normal text-slate-400">(opcional e privada)</span>
            <textarea name="mensagem" rows="3" maxlength="1000" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">{{ old('mensagem') }}</textarea>
        </label>
        <fieldset class="space-y-3 rounded-xl bg-slate-50 p-4 sm:col-span-2">
            <legend class="text-sm font-bold text-slate-800">Localização aproximada para matching</legend>
            <p class="text-xs leading-5 text-slate-500">É usada apenas para encontrar doadores próximos. Não aparece no pedido público. Se não tiveres coordenadas guardadas, podes indicá-las aqui.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="space-y-1 text-xs font-semibold text-slate-600">Latitude
                    <input type="number" step="any" min="-90" max="90" name="latitude" value="{{ old('latitude', $user->latitude) }}" class="w-full rounded-lg border-slate-200 px-3 py-2.5 text-sm font-normal">
                </label>
                <label class="space-y-1 text-xs font-semibold text-slate-600">Longitude
                    <input type="number" step="any" min="-180" max="180" name="longitude" value="{{ old('longitude', $user->longitude) }}" class="w-full rounded-lg border-slate-200 px-3 py-2.5 text-sm font-normal">
                </label>
            </div>
        </fieldset>
        <button class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-red-600 px-5 text-sm font-black text-white hover:bg-red-700 sm:col-span-2"><i data-lucide="send" class="h-4 w-4"></i>Publicar pedido</button>
    </form>
</div>
@endsection
