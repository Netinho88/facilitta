@extends('layouts.app')

@section('title', 'Produtos da Loja')

@section('content')
<div class="max-w-6xl mx-auto space-y-8">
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

    @if ($company->latitude === null || $company->longitude === null)
        <div class="rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800">
            Para publicar produtos e necessario adicionar a localizacao da empresa.
            <a href="{{ route('my-company.index') }}" class="font-bold underline">Editar perfil da empresa</a>
        </div>
    @endif

    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand to-orange-500 text-white p-8 md:p-10 shadow-2xl shadow-orange-500/30 border border-orange-200/30 ring-1 ring-white/15 dark:shadow-[0_30px_80px_-40px_rgba(0,0,0,0.9)]">
        <div class="absolute -top-16 -right-16 h-48 w-48 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-black/10 blur-3xl"></div>
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-1 text-xs font-bold uppercase tracking-[0.2em]">
                    Gestao de Produtos
                </span>
                <div>
                    <h1 class="text-3xl md:text-4xl font-black tracking-tight">Produtos da Loja</h1>
                    <p class="text-sm md:text-base text-white/85 mt-2">
                        Crie, edite e destaque seus produtos com uma apresentacao profissional.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="#novo-produto" class="px-5 py-3 rounded-xl bg-white text-brand font-bold hover:bg-orange-50 transition-colors">
                        Criar novo produto
                    </a>
                    <a href="{{ route('market.company.profile', $company) }}" class="px-5 py-3 rounded-xl border border-white/40 text-white font-semibold hover:bg-white/10 transition-colors">
                        Ver perfil publico
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:w-[340px]">
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-widest text-white/70">Total</p>
                    <p class="text-2xl font-black mt-1">{{ $products->total() }}</p>
                    <p class="text-xs text-white/70 mt-1">Produtos cadastrados</p>
                </div>
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-widest text-white/70">Nesta pagina</p>
                    <p class="text-2xl font-black mt-1">{{ $products->count() }}</p>
                    <p class="text-xs text-white/70 mt-1">Itens exibidos</p>
                </div>
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-widest text-white/70">Ativos</p>
                    <p class="text-2xl font-black mt-1">{{ $products->getCollection()->where('is_active', true)->count() }}</p>
                    <p class="text-xs text-white/70 mt-1">Nesta pagina</p>
                </div>
            </div>
        </div>
    </section>

    <section id="novo-produto" class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
        <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-black text-gray-900">Novo produto</h2>
                <p class="text-sm text-gray-500 mt-1">Preencha os detalhes com clareza para melhorar a conversao.</p>
            </div>
            <div class="flex items-center gap-2 text-xs font-semibold text-gray-500 dark:text-slate-400">
                <span class="inline-flex h-2 w-2 rounded-full bg-brand"></span>
                Campos obrigatorios destacados
            </div>
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('my-company.products.store') }}" enctype="multipart/form-data" class="lg:col-span-2 grid md:grid-cols-2 gap-5">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nome</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preco</label>
                    <input type="number" step="0.01" min="0" name="price" value="{{ old('price', 0) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Estoque</label>
                    <input type="number" min="0" name="stock" value="{{ old('stock', 0) }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Imagem por link (URL)</label>
                    <input type="url" name="image_url" value="{{ old('image_url') }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Ou carregar da maquina</label>
                    <input type="file" name="image_file" accept="image/*" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Descricao</label>
                    <textarea name="description" rows="4" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100">{{ old('description') }}</textarea>
                </div>
                <div class="md:col-span-2 grid md:grid-cols-2 gap-4">
                    <label class="inline-flex items-center gap-3 text-sm text-gray-700">
                        <input type="checkbox" name="entrega_disponivel" value="1" {{ old('entrega_disponivel', 1) ? 'checked' : '' }} class="rounded border-gray-300 text-brand focus:ring-brand">
                        Disponivel para entrega
                    </label>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Preco base da entrega (opcional)</label>
                        <input type="number" step="0.01" min="0" name="taxa_entrega_base" value="{{ old('taxa_entrega_base') }}" class="mt-1 block w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand/30 focus:border-brand dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-100" placeholder="Ex: 1000">
                    </div>
                </div>
                <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-4">
                    <label class="inline-flex items-center gap-3 text-sm text-gray-700">
                        <span class="relative inline-flex items-center">
                            <input type="checkbox" name="is_active" value="1" checked class="sr-only peer">
                    <span class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-brand dark:bg-slate-700"></span>
                            <span class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white shadow transition-all peer-checked:translate-x-5"></span>
                        </span>
                        Produto ativo
                    </label>
                    <button type="submit" class="px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors shadow-lg shadow-orange-500/20">
                        Criar produto
                    </button>
                </div>
            </form>
            <aside class="rounded-2xl border border-orange-100 bg-orange-50/60 p-6 space-y-4 dark:bg-slate-900/70 dark:border-slate-700/70">
                <h3 class="text-sm font-bold uppercase tracking-widest text-brand">Dicas rapidas</h3>
                <div class="space-y-3 text-sm text-gray-600 dark:text-slate-300">
                    <p>Use fotos claras e bem iluminadas para destacar o produto.</p>
                    <p>Adicione uma descricao objetiva com beneficios e detalhes tecnicos.</p>
                    <p>Mantenha o estoque atualizado para evitar pedidos incorretos.</p>
                </div>
                <div class="rounded-xl bg-white p-4 border border-orange-100 dark:bg-slate-900 dark:border-slate-700">
                    <p class="text-xs text-gray-500 uppercase tracking-widest dark:text-slate-400">Preferencias</p>
                    <p class="text-sm font-semibold text-gray-700 mt-1 dark:text-slate-200">Formatos recomendados: JPG, PNG.</p>
                </div>
            </aside>
        </div>
    </section>

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-black text-gray-900">Produtos cadastrados</h2>
                <p class="text-sm text-gray-500 mt-1">Acompanhe e atualize seu catalogo rapidamente.</p>
            </div>
            <div class="flex items-center gap-2 text-xs font-semibold text-gray-500 dark:text-slate-400">
                <span class="inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                Ativo
                <span class="inline-flex h-2 w-2 rounded-full bg-gray-300 ml-3"></span>
                Inativo
            </div>
        </div>
        <div class="mt-6 grid md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($products as $product)
                <article class="group rounded-2xl border border-gray-100 overflow-hidden bg-white shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all dark:bg-slate-900/90 dark:border-slate-700/70 dark:hover:shadow-[0_25px_60px_-35px_rgba(0,0,0,0.9)]">
                    <div class="relative h-40 bg-gradient-to-br from-orange-50 to-orange-100 dark:from-slate-800/90 dark:to-slate-950">
                        @if ($product->imageUrl())
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        @else
                            <div class="h-full w-full flex items-center justify-center text-xs font-semibold text-orange-400 uppercase tracking-widest">
                                Sem imagem
                            </div>
                        @endif
                        <span class="absolute top-3 left-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold {{ $product->is_active ? 'bg-emerald-500/90 text-white' : 'bg-gray-700/80 text-white' }}">
                            {{ $product->is_active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </div>
                    <div class="p-5 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-bold text-gray-900">{{ $product->name }}</p>
                            <span class="text-xs font-semibold text-brand bg-orange-50 border border-orange-100 rounded-full px-2 py-1 dark:bg-orange-500/10 dark:border-orange-500/20">
                                AOA {{ number_format($product->price, 2, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Estoque: <span class="font-semibold text-gray-700 dark:text-slate-200">{{ $product->stock }}</span></p>
                        <p class="text-xs text-gray-500 dark:text-slate-400">
                            Entrega:
                            <span class="font-semibold text-gray-700 dark:text-slate-200">{{ $product->entrega_disponivel ? 'Disponivel' : 'Nao disponivel' }}</span>
                        </p>
                        <div class="pt-2 flex items-center gap-2">
                            <a href="{{ route('my-company.products.edit', $product) }}" class="flex-1 px-3 py-2 rounded-lg text-xs font-semibold bg-orange-50 text-brand border border-orange-100 text-center hover:bg-orange-100 transition-colors dark:bg-orange-500/10 dark:border-orange-500/20 dark:hover:bg-orange-500/20">
                                Editar
                            </a>
                            <form method="POST" action="{{ route('my-company.products.destroy', $product) }}" class="flex-1" x-data="{ confirmDeleteProductOpen: false }">
                                @csrf
                                @method('DELETE')
                                <button type="button" @click="confirmDeleteProductOpen = true" class="w-full px-3 py-2 rounded-lg text-xs font-semibold bg-red-50 text-red-600 border border-red-100 hover:bg-red-100 transition-colors dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20">
                                    Desativar
                                </button>

                                <div
                                    x-show="confirmDeleteProductOpen"
                                    x-transition.opacity
                                    x-cloak
                                    class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4"
                                >
                                    <div class="absolute inset-0 bg-black/60" @click="confirmDeleteProductOpen = false"></div>
                                    <div class="relative w-full sm:max-w-md bg-white dark:bg-slate-900 border border-red-100 dark:border-slate-700 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl">
                                        <h3 class="text-lg font-extrabold text-gray-900 dark:text-white text-center">Desativar produto</h3>
                                        <p class="mt-2 text-sm text-gray-600 dark:text-slate-300 text-center">
                                            Deseja desativar <span class="font-bold">{{ $product->name }}</span>? O produto deixa de aparecer no marketplace e pode ser reativado na edição.
                                        </p>
                                        <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <button
                                                type="button"
                                                @click="confirmDeleteProductOpen = false"
                                                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-gray-700 font-semibold hover:bg-gray-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800"
                                            >
                                                Cancelar
                                            </button>
                                            <button
                                                type="submit"
                                                class="w-full px-4 py-2.5 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700"
                                            >
                                                Sim, desativar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 p-8 text-center text-sm text-gray-500 dark:bg-slate-900 dark:border-slate-700 dark:text-slate-400">
                    Nenhum produto cadastrado ainda. Crie seu primeiro produto usando o formulario acima.
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $products->links() }}
        </div>
    </section>
</div>
@endsection
