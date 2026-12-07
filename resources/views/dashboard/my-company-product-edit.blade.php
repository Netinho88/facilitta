@extends('layouts.app')

@section('title', 'Editar Produto')

@section('content')
<div class="max-w-4xl mx-auto space-y-8">
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand to-orange-500 text-white p-8 md:p-10 shadow-2xl shadow-orange-500/30 border border-orange-200/30 ring-1 ring-white/15 dark:shadow-[0_30px_80px_-40px_rgba(0,0,0,0.9)]">
        <div class="absolute -top-16 -right-16 h-48 w-48 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-black/10 blur-3xl"></div>
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-1 text-xs font-bold uppercase tracking-[0.2em]">
                    Atualizar Produto
                </span>
                <div>
                    <h1 class="text-3xl md:text-4xl font-black tracking-tight">Editar Produto</h1>
                    <p class="text-sm md:text-base text-white/85 mt-2">{{ $product->name }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('my-company.products.index') }}" class="px-5 py-3 rounded-xl bg-white text-brand font-bold hover:bg-orange-50 transition-colors">
                        Ver todos produtos
                    </a>
                    <a href="{{ route('market.company.profile', $company) }}?produto={{ $product->id }}" class="px-5 py-3 rounded-xl border border-white/40 text-white font-semibold hover:bg-white/10 transition-colors">
                        Ver no perfil publico
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:w-[360px]">
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-widest text-white/70">Preco</p>
                    <p class="text-2xl font-black mt-1">AOA {{ number_format($product->price, 2, ',', '.') }}</p>
                    <p class="text-xs text-white/70 mt-1">Valor atual</p>
                </div>
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-widest text-white/70">Estoque</p>
                    <p class="text-2xl font-black mt-1">{{ $product->stock }}</p>
                    <p class="text-xs text-white/70 mt-1">Unidades</p>
                </div>
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-widest text-white/70">Status</p>
                    <p class="text-2xl font-black mt-1">{{ $product->is_active ? 'Ativo' : 'Inativo' }}</p>
                    <p class="text-xs text-white/70 mt-1">Atual</p>
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
        <form method="POST" action="{{ route('my-company.products.update', $product) }}" enctype="multipart/form-data" class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm space-y-6 dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700">Nome</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" required>
            </div>
            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preco</label>
                    <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Estoque</label>
                    <input type="number" min="0" name="stock" value="{{ old('stock', $product->stock) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" required>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Imagem por link (URL)</label>
                <input type="url" name="image_url" value="{{ old('image_url', $product->imageUrl()) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Ou carregar nova imagem da maquina</label>
                <input type="file" name="image_file" accept="image/*" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Descricao</label>
                <textarea name="description" rows="4" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="grid md:grid-cols-2 gap-5">
                <label class="inline-flex items-center gap-3 text-sm text-gray-700">
                    <input type="checkbox" name="entrega_disponivel" value="1" {{ old('entrega_disponivel', $product->entrega_disponivel) ? 'checked' : '' }} class="rounded border-gray-300 text-brand focus:ring-brand">
                    Disponivel para entrega
                </label>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preco base da entrega (opcional)</label>
                    <input type="number" step="0.01" min="0" name="taxa_entrega_base" value="{{ old('taxa_entrega_base', $product->taxa_entrega_base) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" placeholder="Ex: 1000">
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="inline-flex items-center gap-3 text-sm text-gray-700">
                    <span class="relative inline-flex items-center">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="sr-only peer">
                        <span class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-brand dark:bg-slate-700"></span>
                        <span class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white shadow transition-all peer-checked:translate-x-5"></span>
                    </span>
                    Produto ativo
                </label>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400">
                    Ultima atualizacao: {{ $product->updated_at?->format('d/m/Y') ?? '-' }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors shadow-lg shadow-orange-500/20">
                    Salvar alteracoes
                </button>
                <a href="{{ route('my-company.products.index') }}" class="px-6 py-3 rounded-xl border border-gray-200 text-gray-700 font-semibold hover:bg-gray-50">
                    Voltar
                </a>
            </div>
        </form>

        <aside class="space-y-6">
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
                <h3 class="text-sm font-bold uppercase tracking-widest text-brand">Preview rapido</h3>
                <div class="mt-4 rounded-2xl overflow-hidden border border-gray-100 dark:border-slate-700/70">
                    <div class="h-40 bg-gradient-to-br from-orange-50 to-orange-100 dark:from-slate-800/90 dark:to-slate-950">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        @else
                            <div class="h-full w-full flex items-center justify-center text-xs font-semibold text-orange-400 uppercase tracking-widest">
                                Sem imagem
                            </div>
                        @endif
                    </div>
                    <div class="p-4 space-y-2">
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $product->name }}</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Preco: <span class="font-semibold text-gray-700 dark:text-slate-200">AOA {{ number_format($product->price, 2, ',', '.') }}</span></p>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Estoque: <span class="font-semibold text-gray-700 dark:text-slate-200">{{ $product->stock }}</span></p>
                        <p class="text-xs text-gray-500 dark:text-slate-400">
                            Entrega: <span class="font-semibold text-gray-700 dark:text-slate-200">{{ $product->entrega_disponivel ? 'Disponivel' : 'Nao disponivel' }}</span>
                        </p>
                        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold {{ $product->is_active ? 'bg-emerald-500/15 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ $product->is_active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="rounded-3xl border border-orange-100 bg-orange-50/60 p-6 space-y-4 dark:bg-slate-900/70 dark:border-slate-700/70">
                <h3 class="text-sm font-bold uppercase tracking-widest text-brand">Boas praticas</h3>
                <div class="space-y-3 text-sm text-gray-600 dark:text-slate-300">
                    <p>Atualize o preco sempre que houver promocao.</p>
                    <p>Use descricoes curtas e objetivas.</p>
                    <p>Garanta que o estoque esteja correto para evitar cancelamentos.</p>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
