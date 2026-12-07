<header class="fixed top-0 left-0 right-0 z-30 flex h-20 items-center justify-between border-b border-red-100 bg-white/90 px-4 shadow-[0_1px_0_rgba(15,23,42,0.04)] backdrop-blur-sm lg:left-72 lg:px-8 dark:border-slate-800 dark:bg-slate-900/90"
    x-data="navbarSearch()"
    x-init="init()"
>
    <button 
        @click="sidebarOpen = !sidebarOpen"
        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-red-100 bg-red-50 text-red-600 transition hover:bg-red-100 focus:outline-none lg:hidden dark:border-slate-700 dark:bg-slate-800 dark:text-red-200"
    >
        <i data-lucide="menu" class="w-5 h-5"></i>
    </button>

    <div class="flex-1 px-3 lg:px-6">
        <form class="max-w-xl" @submit.prevent>
            <div class="relative">
                <i data-lucide="search" class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500"></i>
                <input
                    type="text"
                    name="q"
                    x-model="query"
                    placeholder="Pesquisar em todo o sistema..."
                    class="w-full rounded-2xl border border-slate-200 bg-slate-50 py-2.5 pl-11 pr-11 text-sm text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-red-300 focus:outline-none focus:ring-4 focus:ring-red-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500"
                />
                <button type="button" x-show="query.length" @click="clear()" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-200">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>

                <div
                    x-show="open"
                    @click.away="open = false"
                    x-cloak
                    class="absolute left-0 right-0 mt-2 overflow-hidden rounded-2xl border border-red-100 bg-white shadow-[0_20px_45px_rgba(15,23,42,0.12)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="border-b border-red-100 px-4 py-3 text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400 dark:border-slate-800 dark:text-slate-500">
                        Resultados
                    </div>
                    <div class="max-h-80 overflow-y-auto">
                        <template x-if="loading">
                            <div class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">Buscando...</div>
                        </template>
                        <template x-if="!loading">
                            <div>
                                <template x-if="results.products.length === 0 && results.hospitals.length === 0 && results.companies.length === 0 && results.users.length === 0 && results.needy.length === 0 && results.help_requests.length === 0 && results.blood.length === 0 && results.categories.length === 0 && results.entertainment.length === 0">
                                    <div class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">Nenhum resultado encontrado.</div>
                                </template>

                                <template x-if="results.hospitals.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Hospitais</div>
                                </template>
                                <template x-for="item in results.hospitals" :key="`h-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.location || 'Perfil público hospitalar'"></div>
                                    </a>
                                </template>
                                <template x-if="results.help_requests.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Pedidos de ajuda</div>
                                </template>
                                <template x-for="item in results.help_requests" :key="`hr-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="[item.category, item.location].filter(Boolean).join(' · ')"></div>
                                    </a>
                                </template>

                                <template x-if="results.products.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Produtos
                                     </div>
                                </template>
                                <template x-for="item in results.products" :key="`p-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.company || 'Empresa'"></div>
                                    </a>
                                </template>

                                <template x-if="results.companies.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Empresas
                                    </div>
                                </template>
                                <template x-for="item in results.companies" :key="`c-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.category || 'Categoria'"></div>
                                    </a>
                                </template>

                                <template x-if="results.users.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Usuarios
                                    </div>
                                </template>
                                <template x-for="item in results.users" :key="`u-${item.id}`">
                                    <template x-if="item.url">
                                        <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                            <div class="font-semibold" x-text="item.name"></div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.email"></div>
                                        </a>
                                    </template>
                                    <template x-if="!item.url">
                                        <div class="px-4 py-2 text-sm text-slate-700 dark:text-slate-200">
                                            <div class="font-semibold" x-text="item.name"></div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.email"></div>
                                        </div>
                                    </template>
                                </template>

                                <template x-if="results.needy.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Necessitados
                                    </div>
                                </template>
                                <template x-for="item in results.needy" :key="`n-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.email"></div>
                                    </a>
                                </template>

                                <template x-if="results.blood.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Grupos Sanguineos
                                    </div>
                                </template>
                                <template x-for="item in results.blood" :key="`b-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.blood_group || 'Grupo sanguineo'"></div>
                                    </a>
                                </template>

                                <template x-if="results.categories.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Categorias
                                    </div>
                                </template>
                                <template x-for="item in results.categories" :key="`cat-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.type || 'Categoria'"></div>
                                    </a>
                                </template>

                                <template x-if="results.entertainment.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Entretenimento
                                    </div>
                                </template>
                                <template x-for="item in results.entertainment" :key="`e-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.category || 'Conteudo'"></div>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="flex items-center gap-3">
        @php
            $navWallet = \App\Models\Wallet::firstOrCreate(['user_id' => auth()->id()]);
            $navBalance = $navWallet->balance_available ?? 0;
        @endphp
        <a href="{{ route('wallet.index') }}" class="flex items-center gap-2 rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-100 dark:border-slate-700 dark:bg-slate-800 dark:text-red-200">
            <i data-lucide="wallet" class="w-4 h-4"></i>
            <span class="hidden md:inline">AOA {{ number_format($navBalance, 2, ',', '.') }}</span>
        </a>
        <a href="/dashboard/cart" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-red-200 hover:text-red-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-red-800 dark:hover:text-red-200">
            <i data-lucide="shopping-cart" class="w-4 h-4"></i>
            <span
                x-show="$store.cart && Number($store.cart.count) > 0"
                x-text="Number($store.cart.count) > 99 ? '99+' : $store.cart.count"
                class="absolute -top-1 -right-1 flex h-4 min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"
            ></span>
        </a>
        <a href="/dashboard/chat" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-red-200 hover:text-red-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-red-800 dark:hover:text-red-200">
            <i data-lucide="message-square" class="w-4 h-4"></i>
            <span
                x-show="$store.chat && Number($store.chat.unread) > 0"
                x-text="Number($store.chat.unread) > 99 ? '99+' : $store.chat.unread"
                class="absolute -top-1 -right-1 flex h-4 min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"
            ></span>
        </a>
        <button type="button" onclick="toggleTheme()" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-red-200 hover:text-red-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-red-800 dark:hover:text-red-200">
            <i data-lucide="moon" class="h-4 w-4 dark:hidden"></i>
            <i data-lucide="sun" class="hidden h-4 w-4 dark:block"></i>
            <span class="sr-only">Alternar modo</span>
        </button>
        <div class="relative" x-data="{ open: false, loading: false, unread: 0, recent: [], refreshTimer: null, base: '{{ url('/dashboard/notifications') }}', async load() { if (this.loading) return; this.loading = true; try { const r = await fetch('{{ route('notifications.unread') }}', { headers: { 'Accept': 'application/json' } }); if (r.ok) { const data = await r.json(); this.unread = data.unread || 0; this.recent = data.recent || []; } } catch (_) {} finally { this.loading = false; } }, async toggle() { this.open = !this.open; if (this.open) await this.load(); }, init() { this.load(); this.refreshTimer = window.setInterval(() => { if (!document.hidden) this.load(); }, 30000); }, destroy() { if (this.refreshTimer) window.clearInterval(this.refreshTimer); } }" x-init="init()" @click.away="open = false">
            <button type="button" @click="toggle()" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-red-200 hover:text-red-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-red-800 dark:hover:text-red-200" aria-label="Abrir notificações" :aria-expanded="open.toString()">
                <i data-lucide="bell" class="w-4 h-4"></i>
                <span x-show="unread > 0" x-text="unread > 99 ? '99+' : unread" class="absolute -top-1 -right-1 flex h-4 min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"></span>
            </button>
            <section x-show="open" x-cloak class="absolute right-0 z-50 mt-2 w-[min(92vw,22rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
                <header class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800"><h2 class="font-black text-slate-900 dark:text-white">Notificações</h2><span class="text-xs font-bold text-red-600" x-text="unread + ' por ler'"></span></header>
                <div class="max-h-96 overflow-y-auto">
                    <template x-if="loading && recent.length === 0"><p class="p-4 text-sm text-slate-500">A carregar…</p></template>
                    <template x-if="!loading && recent.length === 0"><p class="p-4 text-sm text-slate-500">Não tens notificações recentes.</p></template>
                    <template x-for="item in recent" :key="item.id">
                        <a :href="base + '/' + item.id" class="flex gap-3 border-b border-slate-100 px-4 py-3 transition hover:bg-red-50 dark:border-slate-800 dark:hover:bg-slate-800" :class="item.read ? 'opacity-70' : 'bg-red-50/60 dark:bg-red-950/20'">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-200" x-text="(item.kind === 'needy_request' || item.kind === 'needy_response' || item.kind === 'needy_financial') ? '❤️' : (item.kind === 'blood_request' || item.kind === 'blood_request_matched' ? '🩸' : '🔔')"></span>
                            <span class="min-w-0 flex-1"><strong class="block truncate text-sm text-slate-900 dark:text-white" x-text="item.title"></strong><span class="mt-0.5 block line-clamp-2 text-xs text-slate-600 dark:text-slate-300" x-text="item.message"></span><span class="mt-1 block text-[11px] text-slate-400" x-text="item.created_at"></span></span>
                            <span x-show="!item.read" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-red-600" aria-label="Não lida"></span>
                        </a>
                    </template>
                </div>
                <a href="{{ route('notifications.index') }}" class="block bg-slate-50 px-4 py-3 text-center text-sm font-bold text-red-700 hover:bg-red-50 dark:bg-slate-800 dark:text-red-300">Ver todas</a>
            </section>
        </div>

        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2 py-1.5 focus:outline-none transition hover:border-red-200 dark:border-slate-700 dark:bg-slate-800">
                <div class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-full bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-200">
                    <i data-lucide="user" class="w-4 h-4"></i>
                </div>
                <span class="hidden text-sm font-medium text-slate-700 md:block dark:text-slate-200">{{ auth()->user()->name ?? session('fake_user_name', 'Visitante') }}</span>
                <i data-lucide="chevron-down" class="hidden h-4 w-4 text-slate-400 md:block dark:text-slate-500"></i>
            </button>

            <div 
                x-show="open" 
                @click.away="open = false"
                class="absolute right-0 mt-2 w-48 rounded-xl border border-red-100 bg-white py-1 shadow-[0_18px_40px_rgba(15,23,42,0.12)] dark:border-slate-800 dark:bg-slate-900"
                x-cloak
            >
                <a href="/dashboard/profile" class="block px-4 py-2 text-sm text-slate-700 transition hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">Meu Perfil</a>
                <a href="#" class="block px-4 py-2 text-sm text-slate-700 transition hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">Configurações</a>
                <div class="my-1 border-t border-red-100 dark:border-slate-800"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 transition hover:bg-red-50 dark:hover:bg-red-500/10">Sair</button>
                </form>
            </div>
        </div>
    </div>
</header>
