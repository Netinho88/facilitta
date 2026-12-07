@extends('layouts.app')

@section('title', $company->company_name)

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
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

    <section class="relative overflow-hidden rounded-3xl bg-brand text-white p-8 md:p-10 shadow-xl shadow-orange-500/30 border border-orange-200/30">
        <div class="absolute -top-12 -right-10 w-64 h-64 bg-white/15 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-16 -left-10 w-72 h-72 bg-orange-900/25 rounded-full blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
            <div class="space-y-3">
                <p class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 border border-white/25 text-xs font-bold tracking-wide">
                    <i data-lucide="store" class="w-4 h-4"></i>
                    PERFIL DA EMPRESA
                </p>
                <h1 class="text-3xl md:text-4xl font-black leading-tight">{{ $company->company_name }}</h1>
                <p class="text-sm md:text-base text-white/90 max-w-2xl">
                    {{ $company->description ?: 'Empresa parceira no ecossistema Facilita.' }}
                </p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="px-3 py-1 rounded-lg bg-white/20 border border-white/20">Plano: {{ strtoupper($company->plan) }}</span>
                    <span class="px-3 py-1 rounded-lg bg-white/20 border border-white/20">Status: {{ strtoupper($company->status) }}</span>
                    @if($company->isVerified())
                        <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold">Empresa Verificada</span>
                    @endif
                    @if($company->category)
                        <span class="px-3 py-1 rounded-lg bg-white/20 border border-white/20">{{ $company->category->name }}</span>
                    @endif
                    @if($company->subcategory)
                        <span class="px-3 py-1 rounded-lg bg-white/20 border border-white/20">{{ $company->subcategory->name }}</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="bg-white/15 border border-white/20 rounded-2xl p-4 col-span-2 flex items-center gap-3">
                    <div class="w-14 h-14 rounded-xl overflow-hidden bg-white/20 border border-white/20">
                        @if ($company->logo)
                            <img src="{{ $company->logo }}" alt="{{ $company->company_name }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-white/70">
                                <i data-lucide="image" class="w-6 h-6"></i>
                            </div>
                        @endif
                    </div>
                    <div>
                        <p class="text-white/80 text-xs">Foto de perfil</p>
                        <p class="font-semibold mt-1">{{ $company->company_name }}</p>
                    </div>
                </div>
                <div class="bg-white/15 border border-white/20 rounded-2xl p-4">
                    <p class="text-white/80 text-xs">Email</p>
                    <p class="font-semibold mt-1">{{ $company->business_email ?: '-' }}</p>
                </div>
                <div class="bg-white/15 border border-white/20 rounded-2xl p-4">
                    <p class="text-white/80 text-xs">Telefone</p>
                    <p class="font-semibold mt-1">{{ $company->business_phone ?: '-' }}</p>
                </div>
                <div class="bg-white/15 border border-white/20 rounded-2xl p-4 col-span-2">
                    <p class="text-white/80 text-xs">Localizacao</p>
                    <p class="font-semibold mt-1">{{ $company->address ?: '-' }} | {{ $company->province ?: '-' }} / {{ $company->municipality ?: '-' }}</p>
                </div>
            </div>
        </div>
    </section>

    @php
        $gallery = $company->galleryPhotos;
    @endphp
    @if ($gallery->count() > 0)
        <section class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm" x-data="{ slide: 0 }">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-black text-gray-900">Galeria da Empresa</h2>
                <div class="flex items-center gap-2">
                    <button type="button" @click="slide = (slide - 1 + {{ $gallery->count() }}) % {{ $gallery->count() }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm text-gray-600 hover:bg-gray-50">Anterior</button>
                    <button type="button" @click="slide = (slide + 1) % {{ $gallery->count() }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm text-gray-600 hover:bg-gray-50">Proxima</button>
                </div>
            </div>
            <div class="relative h-80 rounded-2xl overflow-hidden bg-gray-100">
                @foreach ($gallery as $index => $photo)
                    <img
                        x-show="slide === {{ $index }}"
                        src="{{ $photo->image }}"
                        alt="Foto da empresa"
                        class="absolute inset-0 w-full h-full object-cover"
                        x-transition.opacity
                    >
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($gallery as $index => $photo)
                    <button type="button" @click="slide = {{ $index }}" class="w-14 h-14 rounded-lg overflow-hidden border border-gray-200">
                        <img src="{{ $photo->image }}" alt="Miniatura" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    <section class="space-y-4">
        <h2 class="text-xl font-black text-gray-900">Produtos da Empresa</h2>
        <div class="grid md:grid-cols-2 gap-4">
            @forelse ($company->products as $product)
                @php
                    $avgRating = round((float) $product->reviews->avg('rating'), 1);
                    $ratingCount = $product->reviews->count();
                    $reactions = $product->reactions->groupBy('reaction')->map->count();
                    $isSelected = $selectedProductId === $product->id;
                @endphp
                <article id="produto-{{ $product->id }}" class="bg-white rounded-2xl border {{ $isSelected ? 'border-brand ring-2 ring-orange-100' : 'border-gray-100' }} overflow-hidden shadow-sm">
                    <div class="h-44 bg-gray-100">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        @endif
                    </div>
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-bold text-gray-900">{{ $product->name }}</h3>
                            <p class="text-sm font-semibold text-brand">AOA {{ number_format($product->price, 2, ',', '.') }}</p>
                        </div>
                        <p class="text-sm text-gray-600">{{ $product->description ?: 'Sem descricao.' }}</p>
                        <div class="text-xs text-gray-500 flex gap-4">
                            <span>Estoque: {{ $product->stock }}</span>
                            <span>Nota media: {{ $ratingCount ? $avgRating : 'Sem nota' }}</span>
                            <span>Avaliacoes: {{ $ratingCount }}</span>
                        </div>
                        <div class="text-xs text-gray-600 flex gap-3">
                            <span>👍 {{ $reactions['like'] ?? 0 }}</span>
                            <span>❤️ {{ $reactions['love'] ?? 0 }}</span>
                            <span>🔥 {{ $reactions['wow'] ?? 0 }}</span>
                        </div>

                        <div class="grid md:grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                            <form method="POST" action="{{ route('market.products.react', $product) }}" class="flex items-center gap-2">
                                @csrf
                                <select name="reaction" class="px-2 py-2 text-sm border border-gray-300 rounded-lg w-full">
                                    <option value="like">👍 Like</option>
                                    <option value="love">❤️ Love</option>
                                    <option value="wow">🔥 Wow</option>
                                </select>
                                <button type="submit" class="px-3 py-2 rounded-lg bg-gray-900 text-white text-sm font-semibold">Reagir</button>
                            </form>
                            <form method="POST" action="{{ route('market.products.review', $product) }}" class="space-y-2">
                                @csrf
                                <div class="flex gap-2">
                                    <select name="rating" class="px-2 py-2 text-sm border border-gray-300 rounded-lg">
                                        <option value="5">5</option>
                                        <option value="4">4</option>
                                        <option value="3">3</option>
                                        <option value="2">2</option>
                                        <option value="1">1</option>
                                    </select>
                                    <button type="submit" class="px-3 py-2 rounded-lg bg-brand text-white text-sm font-semibold">Avaliar</button>
                                </div>
                                <textarea name="comment" rows="2" placeholder="Comente sobre o produto..." class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"></textarea>
                            </form>
                        </div>

                        <div class="grid md:grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                            <form method="POST" action="{{ route('cart.buyNow', $product) }}" class="space-y-2" x-data="{ paymentMethod: 'express', deliveryMode: '{{ $product->entrega_disponivel ? 'delivery' : 'pickup' }}' }" data-wallet-form data-wallet-method-select="payment_method">
                                @csrf
                                <input type="hidden" name="wallet_pin" value="">
                                <input type="hidden" name="delivery_latitude" value="{{ auth()->user()->latitude }}">
                                <input type="hidden" name="delivery_longitude" value="{{ auth()->user()->longitude }}">
                                <input type="hidden" name="delivery_accuracy" value="{{ auth()->user()->location_accuracy }}">
                                <select name="payment_method" class="w-full px-2 py-2 text-sm border border-gray-300 rounded-lg" x-model="paymentMethod">
                                    <option value="express">Express</option>
                                    <option value="facilita_wallet">Carteira Facilita</option>
                                </select>
                                <select name="delivery_mode" class="w-full px-2 py-2 text-sm border border-gray-300 rounded-lg" x-model="deliveryMode">
                                    <option value="delivery" {{ $product->entrega_disponivel ? '' : 'disabled' }}>Quero entrega</option>
                                    <option value="pickup">Vou levantar na loja</option>
                                </select>
                                <button
                                    type="button"
                                    x-show="deliveryMode === 'delivery'"
                                    x-cloak
                                    @click="
                                        if (!navigator.geolocation) { window.showToast && window.showToast('Geolocalizacao nao suportada neste dispositivo.', 'error'); return; }
                                        navigator.geolocation.getCurrentPosition(
                                            (position) => {
                                                $el.form.querySelector('input[name=delivery_latitude]').value = String(position.coords.latitude);
                                                $el.form.querySelector('input[name=delivery_longitude]').value = String(position.coords.longitude);
                                                $el.form.querySelector('input[name=delivery_accuracy]').value = String(position.coords.accuracy || '');
                                                window.showToast && window.showToast('Localizacao capturada para calcular entrega.');
                                            },
                                            () => { window.showToast && window.showToast('Para calcular o valor da entrega, precisamos da sua localizacao.', 'error'); },
                                            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                                        );
                                    "
                                    class="w-full px-3 py-2 rounded-lg border border-brand text-brand text-sm font-semibold hover:bg-orange-50 transition-colors"
                                >
                                    Usar minha localizacao
                                </button>
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-brand text-white text-sm font-semibold hover:bg-orange-600 transition-colors">
                                    Comprar agora
                                </button>
                            </form>
                            <form method="POST" action="{{ route('cart.add', $product) }}" onsubmit="event.preventDefault(); addToCart({{ $product->id }}, this.querySelector('button')); return false;">
                                @csrf
                                <button type="submit" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                                    Add no carrinho
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('offers.create', $product) }}" class="flex items-center gap-2 pt-2 border-t border-gray-100">
                            @csrf
                            <input type="number" step="0.01" min="1" name="offered_price" placeholder="Seu preco" class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-lg" required>
                            <button type="submit" class="px-3 py-2 rounded-lg bg-orange-50 text-brand border border-orange-100 text-sm font-semibold hover:bg-orange-100">
                                Negociar
                            </button>
                        </form>

                        <div class="space-y-2">
                            <p class="text-xs font-bold text-gray-700">Comentarios recentes:</p>
                            @forelse ($product->reviews->take(3) as $review)
                                <div class="text-xs bg-gray-50 border border-gray-100 rounded-lg p-2">
                                    <p class="font-semibold text-gray-700">{{ optional($review->user)->name ?? 'Usuario' }} - Nota {{ $review->rating }}/5</p>
                                    <p class="text-gray-600">{{ $review->comment ?: 'Sem comentario.' }}</p>
                                </div>
                            @empty
                                <p class="text-xs text-gray-500">Sem comentarios ainda.</p>
                            @endforelse
                        </div>
                    </div>
                </article>
            @empty
                <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500">
                    Esta empresa ainda nao possui produtos ativos.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
