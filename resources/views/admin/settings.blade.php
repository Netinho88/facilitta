@extends('layouts.admin')

@section('title', 'Configuracoes')
@section('page_title', 'Configuracoes do Admin')

@section('content')
<div class="max-w-4xl space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-100 p-6">
        <h2 class="text-lg font-bold text-gray-900">Configuracao de Entrega</h2>
        <p class="text-sm text-gray-500 mt-1">Defina o custo por km e o percentual administrativo da plataforma.</p>

        <form method="POST" action="{{ route('admin.settings.delivery') }}" class="mt-5 grid md:grid-cols-2 gap-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700">Valor base por KM (Kz)</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    name="valor_por_km"
                    value="{{ old('valor_por_km', $deliverySetting->valor_por_km ?? 500) }}"
                    class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand"
                    required
                >
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Percentual da plataforma (%)</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    name="percentual_plataforma"
                    value="{{ old('percentual_plataforma', $deliverySetting->percentual_plataforma ?? 10) }}"
                    class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand"
                    required
                >
            </div>
            <div class="md:col-span-2 flex items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="ativo" value="1" {{ old('ativo', $deliverySetting->ativo ?? true) ? 'checked' : '' }}>
                    Configuracao ativa
                </label>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors">
                    Salvar configuracoes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

