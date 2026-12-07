<!-- Mobile Overlay -->
<div 
    x-show="sidebarOpen" 
    @click="closeSidebar()"
    x-transition:enter="transition-opacity ease-linear duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-linear duration-300"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-slate-900/40 z-40 lg:hidden"
    aria-hidden="true"
    x-cloak
></div>

<!-- Sidebar -->
<aside 
    id="app-sidebar"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    x-effect="syncSidebarInert()"
    @click="if ($event.target.closest('a')) sidebarOpen = false"
    @keydown.tab="trapSidebarFocus($event)"
    role="navigation"
    aria-label="Menu principal"
    style="height: 100dvh; padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom);"
    class="fixed inset-y-0 left-0 z-50 flex w-[min(18rem,88vw)] transform flex-col overscroll-contain border-r border-red-100 bg-white/95 shadow-[0_8px_30px_rgba(15,23,42,0.04)] backdrop-blur-sm transition-transform duration-200 ease-in-out lg:static lg:h-screen lg:w-72 lg:transform-none dark:border-slate-800 dark:bg-slate-900/90"
>
    <div class="flex h-20 shrink-0 items-center justify-between border-b border-red-100 px-5 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-600 text-sm font-black text-white shadow-sm">F</div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-red-600/80 dark:text-red-300">Facilita</p>
                <span class="text-lg font-black text-slate-900 dark:text-slate-100">Sistema</span>
            </div>
        </div>
        <button id="mobile-sidebar-close" type="button" @click="closeSidebar()" aria-label="Fechar menu de navegação" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-red-500 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800">
            <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
        </button>
    </div>

    <div class="relative z-20 px-4 py-3 lg:hidden">
        <form class="w-full" @submit.prevent>
            <div class="relative">
                <label class="sr-only" for="mobile-global-search">Pesquisar em todo o sistema</label>
                <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500"></i>
                <input
                    id="mobile-global-search"
                    type="text"
                    name="q"
                    x-model="query"
                    placeholder="Pesquisar..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-10 text-sm text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-red-300 focus:outline-none focus:ring-4 focus:ring-red-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500"
                />
                <button type="button" x-show="query.length" @click="clear()" aria-label="Limpar pesquisa" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-200">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
                @include('components.navbar-search-results')
            </div>
        </form>
    </div>

    <nav class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain p-4" aria-label="Secções">
        <x-nav-link href="{{ route('home.index') }}" :active="request()->is('dashboard/home') || request()->is('dashboard')" :aria-current="request()->routeIs('home.index', 'dashboard') ? 'page' : null" icon="house">
            Home
        </x-nav-link>

        <x-nav-link href="{{ route('overview.index') }}" :active="request()->is('dashboard/overview')" :aria-current="request()->routeIs('overview.index') ? 'page' : null" icon="layout-dashboard">
            Visao Geral
        </x-nav-link>

        <x-nav-link href="{{ route('companies.index') }}" :active="request()->routeIs('companies.index', 'market.company.profile')" :aria-current="request()->routeIs('companies.index', 'market.company.profile') ? 'page' : null" icon="store">
            Marketplace
        </x-nav-link>

        <x-nav-link href="{{ route('facilita-vida.index') }}" :active="request()->routeIs('facilita-vida.*')" :aria-current="request()->routeIs('facilita-vida.*') ? 'page' : null" icon="heart-pulse">
            Facilita Vida
        </x-nav-link>

        @if (auth()->user()->isHospital())
            <x-nav-link href="{{ route('hospital.dashboard') }}" :active="request()->routeIs('hospital.*')" :aria-current="request()->routeIs('hospital.*') ? 'page' : null" icon="stethoscope">
                Dashboard Hospital
            </x-nav-link>
        @endif

        @if (auth()->user()->canAccessCompanyArea())
            <a href="{{ auth()->user()->company && auth()->user()->company->pharmacy ? route('pharmacy.dashboard') : route('my-company.index') }}" aria-current="{{ request()->is('dashboard/my-company') || request()->is('dashboard/pharmacy') ? 'page' : 'false' }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 {{ request()->is('dashboard/my-company') || request()->is('dashboard/pharmacy') ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ request()->is('dashboard/my-company') || request()->is('dashboard/pharmacy') ? 'bg-white text-red-600 shadow-sm dark:bg-slate-900 dark:text-red-200' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
                    <i data-lucide="building-2" class="w-4 h-4"></i>
                </span>
                <span class="flex-1">{{ auth()->user()->company && auth()->user()->company->pharmacy ? 'Gestão de Farmácia' : 'Minha Empresa' }}</span>
                <span
                    x-show="pendingOrders > 0"
                    x-text="pendingOrders > 99 ? '99+' : pendingOrders"
                    class="min-w-[20px] h-5 px-1.5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shadow-sm"
                    x-cloak
                ></span>
            </a>
        @endif

        <x-nav-link href="{{ route('needy.index') }}" :active="request()->routeIs('needy.*')" :aria-current="request()->routeIs('needy.*') ? 'page' : null" icon="heart">
            Necessitados
        </x-nav-link>

        <x-nav-link href="{{ route('blood.index') }}" :active="request()->routeIs('blood.*')" :aria-current="request()->routeIs('blood.*') ? 'page' : null" icon="droplet">
            Doacao de Sangue
        </x-nav-link>

        <x-nav-link href="{{ route('wallet.index') }}" :active="request()->routeIs('wallet.*')" :aria-current="request()->routeIs('wallet.*') ? 'page' : null" icon="wallet">
            Carteira Digital <span class="ml-auto text-[10px] font-semibold text-slate-500 lg:hidden">AOA {{ number_format($navBalance, 2, ',', '.') }}</span>
        </x-nav-link>

        <a href="{{ route('cart.index') }}" aria-current="{{ request()->routeIs('cart.*', 'pharmacy-cart.*') ? 'page' : 'false' }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 {{ request()->is('dashboard/cart') ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ request()->is('dashboard/cart') ? 'bg-white text-red-600 shadow-sm dark:bg-slate-900 dark:text-red-200' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
                <i data-lucide="shopping-cart" class="w-4 h-4"></i>
            </span>
            <span class="flex-1">Carrinho</span>
            <span
                x-show="$store.cart && $store.cart.count > 0"
                x-text="$store.cart.count > 99 ? '99+' : $store.cart.count"
                class="min-w-[20px] h-5 px-1.5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center"
                x-cloak
            ></span>
        </a>

        <x-nav-link href="{{ route('entertainment.index') }}" :active="request()->routeIs('entertainment.index')" :aria-current="request()->routeIs('entertainment.index') ? 'page' : null" icon="clapperboard">
            Entretenimento
        </x-nav-link>

        <a href="{{ route('chat.index') }}" aria-current="{{ request()->routeIs('chat.*') ? 'page' : 'false' }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 {{ request()->is('dashboard/chat*') ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ request()->is('dashboard/chat*') ? 'bg-white text-red-600 shadow-sm dark:bg-slate-900 dark:text-red-200' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
                <i data-lucide="message-square" class="w-4 h-4"></i>
            </span>
            <span class="flex-1">Mensagens</span>
            <span
                x-show="$store.chat && Number($store.chat.unread) > 0"
                x-text="Number($store.chat.unread) > 99 ? '99+' : $store.chat.unread"
                class="min-w-[20px] h-5 px-1.5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center"
            ></span>
        </a>

        <x-nav-link href="{{ route('orders.purchases') }}" :active="request()->routeIs('orders.purchases')" :aria-current="request()->routeIs('orders.purchases') ? 'page' : null" icon="receipt">
            Minhas Compras
        </x-nav-link>

        @if (auth()->user()->canAccessCompanyArea())
            <x-nav-link href="{{ route('orders.sales') }}" :active="request()->routeIs('orders.sales')" :aria-current="request()->routeIs('orders.sales') ? 'page' : null" icon="badge-dollar-sign">
                Minhas Vendas
            </x-nav-link>
        @endif

        <x-nav-link href="{{ route('profile.index') }}" :active="request()->routeIs('profile.index')" :aria-current="request()->routeIs('profile.index') ? 'page' : null" icon="settings">
            Meu Perfil
        </x-nav-link>

        @if (auth()->user()->is_admin ?? false)
            <x-nav-link href="{{ route('admin.dashboard') }}" :active="request()->routeIs('admin.*')" :aria-current="request()->routeIs('admin.*') ? 'page' : null" icon="shield-check">
                Administracao
            </x-nav-link>
        @endif
    </nav>

    <div class="shrink-0 border-t border-red-100 p-4 dark:border-slate-800">
        <button type="button" onclick="toggleTheme()" aria-label="Alternar modo claro ou escuro" class="mb-2 flex min-h-11 w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 dark:text-slate-200 dark:hover:bg-slate-800 lg:hidden">
            <i data-lucide="moon" class="h-4 w-4" aria-hidden="true"></i><span>Alternar tema</span>
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-red-700 transition-all duration-200 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 dark:text-red-200 dark:hover:bg-red-500/10">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-200">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </span>
                <span>Sair</span>
            </button>
        </form>
    </div>
</aside>
