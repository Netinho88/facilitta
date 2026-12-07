<!-- Mobile Overlay -->
<div 
    x-show="sidebarOpen" 
    @click="sidebarOpen = false"
    x-transition:enter="transition-opacity ease-linear duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-linear duration-300"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-slate-900/40 z-40 lg:hidden"
    x-cloak
></div>

<!-- Sidebar -->
<aside 
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed lg:static inset-y-0 left-0 z-50 w-72 bg-white/95 border-r border-red-100 transform transition-transform duration-200 ease-in-out lg:transform-none flex flex-col h-screen shadow-[0_8px_30px_rgba(15,23,42,0.04)] backdrop-blur-sm dark:bg-slate-900/90 dark:border-slate-800"
>
    <div class="flex h-20 items-center justify-between border-b border-red-100 px-5 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-600 text-sm font-black text-white shadow-sm">F</div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-red-600/80 dark:text-red-300">Facilita</p>
                <span class="text-lg font-black text-slate-900 dark:text-slate-100">Sistema</span>
            </div>
        </div>
    </div>

    <nav class="flex-1 space-y-2 overflow-y-auto p-4">
        <x-nav-link href="/dashboard/home" :active="request()->is('dashboard/home') || request()->is('dashboard')" icon="house">
            Home
        </x-nav-link>

        <x-nav-link href="/dashboard/overview" :active="request()->is('dashboard/overview')" icon="layout-dashboard">
            Visao Geral
        </x-nav-link>

        <x-nav-link href="/dashboard/companies" :active="request()->is('dashboard/companies')" icon="store">
            Marketplace
        </x-nav-link>

        <x-nav-link href="/facilita-vida" :active="request()->is('facilita-vida')" icon="heart-pulse">
            Facilita Vida
        </x-nav-link>

        @if (auth()->user()->isHospital())
            <x-nav-link href="/hospital/dashboard" :active="request()->is('hospital*')" icon="stethoscope">
                Dashboard Hospital
            </x-nav-link>
        @endif

        @if (auth()->user()->canAccessCompanyArea())
            <a href="{{ auth()->user()->company && auth()->user()->company->pharmacy ? route('pharmacy.dashboard') : route('my-company.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 {{ request()->is('dashboard/my-company') || request()->is('dashboard/pharmacy') ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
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

        <x-nav-link href="/dashboard/needy" :active="request()->is('dashboard/needy')" icon="heart">
            Necessitados
        </x-nav-link>

        <x-nav-link href="/dashboard/blood" :active="request()->is('dashboard/blood')" icon="droplet">
            Doacao de Sangue
        </x-nav-link>

        <x-nav-link href="/dashboard/wallet" :active="request()->is('dashboard/wallet')" icon="wallet">
            Carteira Digital
        </x-nav-link>

        <a href="/dashboard/cart" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 {{ request()->is('dashboard/cart') ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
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

        <x-nav-link href="/dashboard/entertainment" :active="request()->is('dashboard/entertainment')" icon="clapperboard">
            Entretenimento
        </x-nav-link>

        <a href="/dashboard/chat" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 {{ request()->is('dashboard/chat*') ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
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

        <x-nav-link href="/dashboard/purchases" :active="request()->is('dashboard/purchases')" icon="receipt">
            Minhas Compras
        </x-nav-link>

        @if (auth()->user()->canAccessCompanyArea())
            <x-nav-link href="/dashboard/sales" :active="request()->is('dashboard/sales')" icon="badge-dollar-sign">
                Minhas Vendas
            </x-nav-link>
        @endif

        <x-nav-link href="/dashboard/profile" :active="request()->is('dashboard/profile')" icon="settings">
            Meu Perfil
        </x-nav-link>

        @if (auth()->user()->is_admin ?? false)
            <x-nav-link href="/admin" :active="request()->is('admin*')" icon="shield-check">
                Administracao
            </x-nav-link>
        @endif
    </nav>

    <div class="border-t border-red-100 p-4 dark:border-slate-800">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-red-700 transition-all duration-200 hover:bg-red-50 dark:text-red-200 dark:hover:bg-red-500/10">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-200">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </span>
                <span>Sair</span>
            </button>
        </form>
    </div>
</aside>
