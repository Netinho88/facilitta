@extends('layouts.app')

@section('title', 'Marketplace')
@section('requires_location', '1')

@section('content')
<div
    class="max-w-7xl mx-auto space-y-8"
    x-data="{
        query: '',
        activeCategory: @js($selectedCategory ?? ''),
        isMatch(el) {
            const cat = (this.activeCategory || '').toLowerCase().trim();
            const category = (el.dataset.category || '').toLowerCase();
            const matchesCat = !cat || category === cat;
            return matchesCat;
        },
        resetFilters() {
            this.activeCategory = '';
        },
        init() {
            window.addEventListener('local-search', (event) => {
                this.query = event.detail?.query || '';
            });
        }
    }"
>
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="relative overflow-hidden rounded-[32px] bg-gradient-to-br from-slate-900 via-slate-900 to-brand text-white p-8 md:p-10 shadow-2xl shadow-orange-500/20 border border-white/10">
        <div class="absolute -top-24 -right-16 h-56 w-56 rounded-full bg-brand/25 blur-3xl"></div>
        <div class="absolute -bottom-24 -left-10 h-64 w-64 rounded-full bg-orange-300/20 blur-3xl"></div>
        <div class="relative grid gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
            <div class="space-y-5">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1 text-xs font-semibold uppercase tracking-[0.3em]">
                    Marketplace Facilita
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl font-black tracking-tight">Descubra, compare e compre</h2>
                    <p class="text-sm md:text-base text-white/80 mt-2">
                        Produtos de empresas verificadas, com informacoes claras e acesso direto ao carrinho.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-white/10 p-4 backdrop-blur">
                        <p class="text-[11px] uppercase tracking-widest text-white/60">Produtos</p>
                        <p class="text-2xl font-black mt-1">{{ $companyProducts->total() }}</p>
                        <p class="text-xs text-white/60 mt-1">Catalogo total</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-4 backdrop-blur">
                        <p class="text-[11px] uppercase tracking-widest text-white/60">Nesta pagina</p>
                        <p class="text-2xl font-black mt-1">{{ $companyProducts->count() }}</p>
                        <p class="text-xs text-white/60 mt-1">Itens carregados</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-4 backdrop-blur">
                        <p class="text-[11px] uppercase tracking-widest text-white/60">Filtro</p>
                        <p class="text-2xl font-black mt-1" x-text="activeCategory ? activeCategory : 'Todas'"></p>
                        <p class="text-xs text-white/60 mt-1">Categoria ativa</p>
                    </div>
                </div>
            </div>
            <div class="space-y-4">
                <div class="rounded-2xl bg-white/10 p-5 border border-white/10 backdrop-blur">
                    <div class="flex items-center justify-between">
                        <p class="text-xs uppercase tracking-widest text-white/70">Acoes rapidas</p>
                        <button type="button" @click="resetFilters()" class="text-xs font-bold text-white/80 hover:text-white">
                            Limpar filtros
                        </button>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="activeCategory = ''"
                            :class="activeCategory === '' ? 'bg-white text-slate-900' : 'bg-white/10 text-white/80 hover:bg-white/20'"
                            class="px-4 py-2 rounded-full text-xs font-bold transition-all"
                        >
                            Todas
                        </button>
                        @foreach ($categories as $category)
                            <button
                                type="button"
                                @click="activeCategory = @js($category)"
                                :class="activeCategory === @js($category) ? 'bg-white text-slate-900' : 'bg-white/10 text-white/80 hover:bg-white/20'"
                                class="px-4 py-2 rounded-full text-xs font-bold transition-all"
                            >
                                {{ $category }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @forelse ($companyProducts as $product)
            <article
                class="group bg-white rounded-3xl border border-gray-100 overflow-hidden hover:shadow-2xl hover:-translate-y-1 transition-all dark:bg-slate-900/90 dark:border-slate-700/70 dark:hover:shadow-[0_30px_70px_-35px_rgba(0,0,0,0.9)]"
                data-name="{{ $product->name }}"
                data-company="{{ optional($product->company)->company_name ?? '' }}"
                data-category="{{ optional(optional($product->company)->category)->name ?? 'Empresa' }}"
                data-search-item
                data-search-text="{{ $product->name }} {{ optional($product->company)->company_name ?? '' }} {{ optional(optional($product->company)->category)->name ?? '' }} {{ $product->description }}"
                x-show="isMatch($el)"
                x-transition
            >
                <div class="h-44 bg-gradient-to-br from-orange-50 to-orange-100 dark:from-slate-800/90 dark:to-slate-950">
                    @if ($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    @else
                        <div class="h-full w-full flex items-center justify-center text-xs font-semibold text-orange-400 uppercase tracking-widest">
                            Sem imagem
                        </div>
                    @endif
                </div>
                <div class="p-6">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg overflow-hidden bg-gray-100 border border-gray-200 dark:bg-slate-800/80 dark:border-slate-700/70">
                                @if (optional($product->company)->logo)
                                    <img src="{{ $product->company->logo }}" alt="{{ $product->company->company_name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                @endif
                            </div>
                            <span class="text-xs text-gray-500 dark:text-slate-300">{{ optional($product->company)->company_name ?? '-' }}</span>
                        </div>
                        @if ($product->company && $product->company->isVerified())
                            <span class="text-[10px] px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20">
                                Verificada
                            </span>
                        @endif
                    </div>

                    <span class="text-xs font-bold text-brand uppercase tracking-wider">
                        {{ optional(optional($product->company)->category)->name ?? 'Empresa' }}
                    </span>
                    <h3 class="font-bold text-lg text-gray-900 mt-1 dark:text-white">{{ $product->name }}</h3>
                    <p class="text-sm text-gray-500 mt-1 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($product->description, 80) }}</p>
                    <div class="mt-3 flex items-center justify-between">
                        <p class="text-sm font-semibold text-brand">AOA {{ number_format($product->price, 2, ',', '.') }}</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Empresa: {{ optional($product->company)->company_name ?? '-' }}</p>
                    </div>

                    @if ($product->company)
                        <div class="mt-4 space-y-2">
                            <p class="text-[11px] text-gray-500 dark:text-slate-400">
                                Entrega, localizacao e pagamento sao definidos no carrinho.
                            </p>
                            <a href="{{ route('market.company.profile', $product->company) }}?produto={{ $product->id }}" class="w-full inline-flex items-center justify-center gap-2 bg-white border-2 border-gray-100 text-gray-700 py-2 rounded-2xl font-bold text-sm hover:border-brand hover:text-brand transition-all dark:bg-slate-900/70 dark:border-slate-700/70 dark:text-slate-200 dark:hover:border-brand">
                                Ver Perfil da Empresa <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </a>
                            <form method="POST" action="{{ route('cart.add', $product) }}" onsubmit="event.preventDefault(); addToCart({{ $product->id }}, this.querySelector('button')); return false;">
                                @csrf
                                <button type="submit" class="w-full px-3 py-2 rounded-2xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors">
                                    Adicionar ao carrinho
                                </button>
                            </form>
                            <a href="{{ route('cart.index') }}" class="w-full inline-flex items-center justify-center px-3 py-2 rounded-2xl border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                Ir para carrinho
                            </a>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="md:col-span-2 xl:col-span-3 bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500 dark:bg-slate-900 dark:border-slate-800 dark:text-slate-400">
                Nenhum produto encontrado no marketplace.
            </div>
        @endforelse
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 p-4 text-xs text-gray-500 dark:bg-slate-900 dark:border-slate-800 dark:text-slate-400" data-search-ignore>
        A busca em tempo real filtra apenas os itens carregados nesta pagina.
    </div>

    <div>
        {{ $companyProducts->links() }}
    </div>
</div>
@endsection
