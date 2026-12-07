@extends('layouts.public')

@section('title', 'Perfil Publico')

@section('content')
@php
    $avatarUrl = $user->company && $user->company->logo
        ? $user->company->logo
        : 'https://ui-avatars.com/api/?name=' . urlencode($user->name ?? 'Usuario') . '&background=FF6B00&color=fff&size=256';
    $ratingValue = (float) ($ratingAverage ?? 0);
    $ratingStars = (int) round($ratingValue);
    $typeLabels = [
        'company' => 'Empresa',
        'user' => 'Usuario',
        'needy' => 'Necessitado',
        'hospital' => 'Hospital',
    ];
    $typeColors = [
        'company' => 'bg-blue-100 text-blue-700',
        'user' => 'bg-emerald-100 text-emerald-700',
        'needy' => 'bg-amber-100 text-amber-700',
        'hospital' => 'bg-red-100 text-red-700',
    ];
    $profileType = $user->company || $user->account_type === 'company' || $user->type === 'company'
        ? 'company'
        : (($user->type === 'needy' || $user->needs_mode_enabled) ? 'needy' : 'user');
    $typeLabel = $typeLabels[$profileType] ?? 'Usuario';
    $typeColor = $typeColors[$profileType] ?? 'bg-gray-100 text-gray-700';
    $memberSince = optional($user->created_at)->translatedFormat('F \\d\\e Y');
    $bloodType = $user->blood_type ?? $user->blood_group;
    $solidarityLevel = strtolower((string) optional($user->userLevel)->nivel ?: 'bronze');
    $solidarityLevelLabel = ucfirst($solidarityLevel);
@endphp

<div
    class="bg-gray-50 min-h-screen"
    x-data="{
        isFollowing: @json($isFollowing ?? false),
        followersCount: {{ (int) ($followersCount ?? 0) }},
        followBusy: false,
        canFollow: @json(auth()->check()),
        followUrl: '{{ route('profile.follow.toggle', $user) }}',
        loginUrl: '{{ route('login') }}',
        async toggleFollow() {
            if (!this.canFollow) {
                window.location.href = this.loginUrl;
                return;
            }
            if (this.followBusy) return;
            this.followBusy = true;
            try {
                const res = await fetch(this.followUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    }
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    return;
                }
                this.isFollowing = !!data.is_following;
                this.followersCount = Number(data.followers_count || 0);
            } catch (e) {
                // silent
            } finally {
                this.followBusy = false;
            }
        },
        sidebarOpen: false,
        pendingOrders: 0
    }"
>
    @auth
        <div class="flex h-screen overflow-hidden">
            @include('components.sidebar')
            <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
                @include('components.navbar')
                <main class="w-full p-6 mt-16">
                    <div class="max-w-7xl mx-auto">
    @else
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @endauth
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-6">
                <section class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-r from-brand to-orange-500 h-32"></div>
                    <div class="px-6 pb-6">
                        <div class="flex flex-col sm:flex-row gap-6 -mt-16 relative">
                            <div class="flex-shrink-0">
                                <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="w-32 h-32 rounded-full border-4 border-white shadow-xl object-cover">
                            </div>

                            <div class="flex-1 pt-16 sm:pt-4">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                                    <div>
                                        <div class="flex items-center gap-2 mb-2">
                                            <h1 class="text-2xl font-bold text-gray-900">{{ $user->company->company_name ?? $user->name }}</h1>
                                            @if ($user->company && $user->company->isVerified())
                                                <i data-lucide="badge-check" class="w-5 h-5 text-brand"></i>
                                            @endif
                                        </div>
                                        <span class="inline-block px-3 py-1 rounded-full text-sm font-medium mb-3 {{ $typeColor }}">
                                            {{ $typeLabel }}
                                        </span>
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold mb-3 bg-indigo-100 text-indigo-700">
                                            Selo Solidario: {{ $solidarityLevelLabel }}
                                        </span>

                                        <div class="flex items-center gap-4 mb-2">
                                            <div class="flex items-center gap-1">
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <i data-lucide="star" class="w-4 h-4 {{ $star <= $ratingStars ? 'text-brand fill-brand' : 'text-gray-300' }}"></i>
                                                @endfor
                                                <span class="ml-2 text-base font-semibold text-gray-900">{{ number_format($ratingValue, 1) }}</span>
                                                <span class="text-sm text-gray-500">({{ $ratingCount }} avaliacoes)</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1 text-gray-600">
                                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                                            <span class="text-sm">{{ $user->company->province ?? 'Angola' }}</span>
                                        </div>
                                        <div class="flex items-center gap-1 text-gray-600 mt-1">
                                            <i data-lucide="users" class="w-4 h-4"></i>
                                            <span class="text-sm"><span x-text="followersCount"></span> seguidores</span>
                                        </div>
                                        <div class="flex items-center gap-1 text-gray-600 mt-1">
                                            <i data-lucide="droplet" class="w-4 h-4"></i>
                                            @if ($canViewBloodType && $bloodType)
                                                <span class="text-sm">Grupo sanguineo: <strong>{{ $bloodType }}</strong></span>
                                            @else
                                                <span class="text-sm">Ao tornar seu grupo sanguineo visivel, voce pode ajudar a salvar vidas.</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="hidden sm:flex flex-col gap-2 lg:mt-16">
                                        @auth
                                            @if (auth()->id() !== $user->id)
                                                <form method="POST" action="{{ route('chat.start') }}">
                                                    @csrf
                                                    <input type="hidden" name="seller_user_id" value="{{ $user->id }}">
                                                    <button type="submit" class="px-4 py-2 bg-brand text-white rounded-lg hover:bg-orange-600 flex items-center gap-2 transition-colors">
                                                        <i data-lucide="message-square" class="w-4 h-4"></i>
                                                        Enviar Mensagem
                                                    </button>
                                                </form>
                                            @else
                                                <a href="{{ route('chat.index') }}" class="px-4 py-2 bg-brand text-white rounded-lg hover:bg-orange-600 flex items-center gap-2 transition-colors">
                                                    <i data-lucide="message-square" class="w-4 h-4"></i>
                                                    Minhas Mensagens
                                                </a>
                                            @endif
                                        @else
                                            <a href="{{ route('login') }}" class="px-4 py-2 bg-brand text-white rounded-lg hover:bg-orange-600 flex items-center gap-2 transition-colors">
                                                <i data-lucide="message-square" class="w-4 h-4"></i>
                                                Enviar Mensagem
                                            </a>
                                        @endauth

                                        <button @click="toggleFollow" :disabled="followBusy" class="px-4 py-2 rounded-lg border transition-colors disabled:opacity-70 disabled:cursor-not-allowed" :class="isFollowing ? 'border-brand text-brand' : 'bg-white border-gray-300 text-gray-700 hover:border-brand hover:text-brand dark:bg-white dark:border-brand dark:text-brand dark:hover:bg-orange-50 dark:hover:text-brand'">
                                            <span x-text="isFollowing ? 'Seguindo' : 'Seguir'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex sm:hidden flex-col gap-2 mt-4">
                            @auth
                                @if (auth()->id() !== $user->id)
                                    <form method="POST" action="{{ route('chat.start') }}">
                                        @csrf
                                        <input type="hidden" name="seller_user_id" value="{{ $user->id }}">
                                        <button type="submit" class="w-full px-4 py-2 bg-brand text-white rounded-lg hover:bg-orange-600 flex items-center justify-center gap-2 transition-colors">
                                            <i data-lucide="message-square" class="w-4 h-4"></i>
                                            Enviar Mensagem
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('chat.index') }}" class="w-full px-4 py-2 bg-brand text-white rounded-lg hover:bg-orange-600 flex items-center justify-center gap-2 transition-colors">
                                        <i data-lucide="message-square" class="w-4 h-4"></i>
                                        Minhas Mensagens
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="w-full px-4 py-2 bg-brand text-white rounded-lg hover:bg-orange-600 flex items-center justify-center gap-2 transition-colors">
                                    <i data-lucide="message-square" class="w-4 h-4"></i>
                                    Enviar Mensagem
                                </a>
                            @endauth

                            <button @click="toggleFollow" :disabled="followBusy" class="w-full px-4 py-2 rounded-lg border transition-colors disabled:opacity-70 disabled:cursor-not-allowed" :class="isFollowing ? 'border-brand text-brand' : 'bg-white border-gray-300 text-gray-700 hover:border-brand hover:text-brand dark:bg-white dark:border-brand dark:text-brand dark:hover:bg-orange-50 dark:hover:text-brand'">
                                <span x-text="isFollowing ? 'Seguindo' : 'Seguir'"></span>
                            </button>
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Sobre</h2>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        {{ $user->company->description ?? $user->description ?? 'Perfil em atualizacao.' }}
                    </p>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <i data-lucide="calendar-days" class="w-6 h-6 text-brand mx-auto mb-2"></i>
                            <div class="text-sm text-gray-500">Membro desde</div>
                            <div class="text-base font-semibold text-gray-900 mt-1">{{ $memberSince }}</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <i data-lucide="package" class="w-6 h-6 text-brand mx-auto mb-2"></i>
                            <div class="text-sm text-gray-500">Produtos</div>
                            <div class="text-base font-semibold text-gray-900 mt-1">{{ $products->count() }}</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <i data-lucide="medal" class="w-6 h-6 text-brand mx-auto mb-2"></i>
                            <div class="text-sm text-gray-500">Avaliacoes</div>
                            <div class="text-base font-semibold text-gray-900 mt-1">{{ $ratingCount }}</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <i data-lucide="shopping-bag" class="w-6 h-6 text-brand mx-auto mb-2"></i>
                            <div class="text-sm text-gray-500">Vendas</div>
                            <div class="text-base font-semibold text-gray-900 mt-1">{{ number_format($salesCount) }}</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <i data-lucide="users" class="w-6 h-6 text-brand mx-auto mb-2"></i>
                            <div class="text-sm text-gray-500">Seguidores</div>
                            <div class="text-base font-semibold text-gray-900 mt-1" x-text="followersCount"></div>
                        </div>
                    </div>
                </section>

                @if (($activeHelpRequests ?? collect())->isNotEmpty())
                    <section class="space-y-4 rounded-2xl border border-orange-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="profile-help-requests-title">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-orange-700">Modo de necessidade</p>
                            <h2 id="profile-help-requests-title" class="mt-1 text-xl font-black text-gray-900">Pedidos de ajuda ativos</h2>
                            <p class="mt-1 text-sm text-gray-500">Escolhe um pedido para ver como ajudar. Os detalhes privados não são publicados neste perfil.</p>
                        </div>
                        <div class="grid gap-3">
                            @foreach ($activeHelpRequests as $helpRequest)
                                <article class="flex flex-col gap-3 rounded-xl border border-gray-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <h3 class="break-words font-bold text-gray-900">{{ $helpRequest->title }}</h3>
                                        <p class="mt-1 text-sm text-gray-600">{{ $helpRequest->category }} · {{ $helpRequest->municipio }}, {{ $helpRequest->provincia }}</p>
                                        <p class="mt-1 text-xs font-bold uppercase tracking-wide text-orange-700">Urgência {{ $helpRequest->urgency }}</p>
                                    </div>
                                    <a href="{{ route('needy.requests.show', $helpRequest) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-orange-600 px-5 text-sm font-black text-white transition hover:bg-orange-700">
                                        {{ auth()->id() === $user->id ? 'Ver pedido' : 'Ajudar' }}
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($user->type === 'needy' && auth()->check() && auth()->id() !== $user->id)
                    <section class="space-y-4 rounded-2xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-700">Carteira Facilita</p>
                            <h2 class="mt-1 text-xl font-black text-gray-900">Fazer uma doação direta</h2>
                            <p class="mt-1 text-sm text-gray-500">O valor será enviado para a carteira desta pessoa. Confirma com o PIN da tua carteira.</p>
                        </div>
                        @if (session('status'))<p class="rounded-lg bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>@endif
                        @if ($errors->any())<p class="rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</p>@endif
                        <form method="POST" action="{{ route('needy.donate', $user) }}" class="grid gap-3 sm:grid-cols-3">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $directDonationKey) }}">
                            <label class="text-sm font-bold text-gray-700">Valor (Kz)
                                <input type="text" inputmode="decimal" name="amount" value="{{ old('amount') }}" required maxlength="13" class="mt-1 w-full rounded-xl border-gray-200 px-3 py-3 font-normal" placeholder="1.00">
                            </label>
                            <label class="text-sm font-bold text-gray-700">PIN da carteira
                                <input type="password" name="wallet_pin" required minlength="4" maxlength="6" inputmode="numeric" autocomplete="off" class="mt-1 w-full rounded-xl border-gray-200 px-3 py-3 font-normal">
                            </label>
                            <div class="flex items-end"><button class="min-h-12 w-full rounded-xl bg-rose-600 px-4 font-black text-white hover:bg-rose-700">Confirmar doação</button></div>
                        </form>
                    </section>
                @endif

                <section class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-gray-900">Produtos em Destaque</h2>
                        @if ($user->company)
                            <a href="{{ route('market.company.profile', $user->company) }}" class="text-brand hover:text-orange-600 flex items-center gap-2 transition-colors">
                                Ver todos
                                <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @forelse ($products->take(4) as $product)
                            <article class="group border border-gray-200 rounded-lg overflow-hidden hover:shadow-lg transition-all duration-300 hover:border-brand">
                                <div class="aspect-square overflow-hidden bg-gray-100">
                                    @if ($product->imageUrl())
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    @endif
                                </div>
                                <div class="p-4">
                                    <h3 class="font-semibold text-gray-900 mb-2 line-clamp-1">{{ $product->name }}</h3>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xl font-bold text-brand">AOA {{ number_format($product->price, 2, ',', '.') }}</span>
                                        <span class="text-xs text-gray-500">Estoque: {{ $product->stock }}</span>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-gray-500">
                                Nenhum produto em destaque ainda.
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">Avaliacoes ({{ $ratingCount }})</h2>
                    <div class="space-y-4">
                        @forelse ($reviews as $review)
                            <article class="border-b border-gray-200 last:border-0 pb-4 last:pb-0">
                                <div class="flex gap-4">
                                    <div class="w-12 h-12 rounded-full bg-orange-100 text-brand font-bold flex items-center justify-center flex-shrink-0">
                                        {{ mb_strtoupper(mb_substr($review->user->name ?? 'U', 0, 1)) }}
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <h4 class="font-semibold text-gray-900">{{ $review->user->name ?? 'Usuario' }}</h4>
                                                <p class="text-sm text-gray-500">{{ optional($review->created_at)->format('d/m/Y') }}</p>
                                            </div>
                                            <div class="flex gap-0.5">
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <i data-lucide="star" class="w-4 h-4 {{ $star <= (int) $review->rating ? 'text-brand fill-brand' : 'text-gray-300' }}"></i>
                                                @endfor
                                            </div>
                                        </div>
                                        <p class="text-gray-600 leading-relaxed">{{ $review->comment ?: 'Sem comentario adicional.' }}</p>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <p class="text-sm text-gray-500">Ainda nao existem avaliacoes publicas para este perfil.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-1 space-y-6">
                <div class="bg-white rounded-lg shadow-sm p-6 lg:sticky lg:top-24">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Estatisticas</h3>
                    <div class="space-y-3 mb-6">
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center">
                                <i data-lucide="star" class="w-5 h-5 text-brand"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Avaliacao media</p>
                                <p class="text-base font-bold text-gray-900">{{ number_format($ratingValue, 1) }}/5</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center">
                                <i data-lucide="badge-check" class="w-5 h-5 text-brand"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Status</p>
                                <p class="text-base font-bold text-gray-900">{{ $user->company && $user->company->isVerified() ? 'Verificada' : 'Ativa' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-200 my-6"></div>

                    <h3 class="text-lg font-bold text-gray-900 mb-4">Contato</h3>
                    <div class="space-y-3">
                        @if ($user->company && $user->company->business_phone)
                            <a href="tel:{{ preg_replace('/\\s+/', '', $user->company->business_phone) }}" class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors group">
                                <i data-lucide="phone" class="w-5 h-5 text-gray-400 group-hover:text-brand"></i>
                                <span class="text-sm text-gray-600 group-hover:text-brand">{{ $user->company->business_phone }}</span>
                            </a>
                        @endif

                        @if ($user->company && $user->company->business_email)
                            <a href="mailto:{{ $user->company->business_email }}" class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors group">
                                <i data-lucide="mail" class="w-5 h-5 text-gray-400 group-hover:text-brand"></i>
                                <span class="text-sm text-gray-600 group-hover:text-brand">{{ $user->company->business_email }}</span>
                            </a>
                        @endif

                        @if (!$user->company || (!$user->company->business_phone && !$user->company->business_email))
                            <p class="text-sm text-gray-500">Nenhum contato publico informado.</p>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    @auth
                    </div>
                </main>
            </div>
        </div>
    @else
        </div>
    @endauth
</div>

@auth
    <script>
        if (typeof window.toggleTheme !== 'function') {
            window.toggleTheme = function () {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            };
        }

        if (typeof window.navbarSearch !== 'function') {
            window.navbarSearch = function () {
                return {
                    query: '',
                    open: false,
                    loading: false,
                    results: { products: [], companies: [], users: [], needy: [], blood: [], categories: [], entertainment: [] },
                    timer: null,
                    scope: 'global',
                    init() {
                        this.$watch('query', (value) => {
                            const q = (value || '').trim();
                            if (this.timer) clearTimeout(this.timer);
                            if (!q) {
                                this.results = { products: [], companies: [], users: [], needy: [], blood: [], categories: [], entertainment: [] };
                                this.open = false;
                                return;
                            }
                            this.timer = setTimeout(async () => {
                                this.loading = true;
                                this.open = true;
                                try {
                                    const res = await fetch(`{{ route('search.global') }}?q=${encodeURIComponent(q)}`, {
                                        headers: { 'Accept': 'application/json' }
                                    });
                                    if (!res.ok) throw new Error('Falha na busca');
                                    const data = await res.json();
                                    this.results = data || { products: [], companies: [], users: [], needy: [], blood: [], categories: [], entertainment: [] };
                                } catch (e) {
                                    this.results = { products: [], companies: [], users: [], needy: [], blood: [], categories: [], entertainment: [] };
                                } finally {
                                    this.loading = false;
                                }
                            }, 250);
                        });
                    },
                    clear() {
                        this.query = '';
                        this.open = false;
                        this.results = { products: [], companies: [], users: [], needy: [], blood: [], categories: [], entertainment: [] };
                    }
                };
            };
        }

        document.addEventListener('alpine:init', () => {
            if (!Alpine.store('chat')) {
                Alpine.store('chat', { unread: 0 });
            }
            if (!Alpine.store('cart')) {
                Alpine.store('cart', { count: 0 });
            }
        });
    </script>
@endauth
@endsection
