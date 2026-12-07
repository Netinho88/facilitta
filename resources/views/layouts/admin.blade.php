<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Facilita Admin - @yield('title', 'Dashboard')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .dark .bg-white { background-color: #0f172a; }
        .dark .bg-gray-50 { background-color: #0b1220; }
        .dark .bg-gray-100 { background-color: #111827; }
        .dark .border-gray-100 { border-color: #1f2937; }
        .dark .border-gray-200 { border-color: #334155; }
        .dark .text-gray-900 { color: #f1f5f9; }
        .dark .text-gray-800 { color: #e2e8f0; }
        .dark .text-gray-700 { color: #cbd5e1; }
        .dark .text-gray-600 { color: #94a3b8; }
        .dark .text-gray-500 { color: #94a3b8; }
        .dark .text-gray-400 { color: #64748b; }
        .dark input,
        .dark textarea,
        .dark select {
            background-color: #0b1220;
            border-color: #334155;
            color: #e2e8f0;
        }
        .dark input::placeholder,
        .dark textarea::placeholder {
            color: #64748b;
        }
    </style>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            DEFAULT: '#FF6B00',
                            50: '#fff7ed',
                            100: '#ffedd5',
                            600: '#ea580c',
                        }
                    }
                }
            }
        }
    </script>
    <script>
        (function () {
            const stored = localStorage.getItem('theme');
            const theme = stored === 'dark' ? 'dark' : 'light';
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
            window.toggleTheme = function () {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            };
        })();
    </script>
</head>
<body class="bg-gray-50 text-gray-800 dark:bg-slate-950 dark:text-slate-100">
    <div class="min-h-screen">
        <div id="admin-overlay" class="fixed inset-0 bg-black/40 z-30 hidden md:hidden"></div>
        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-gray-100 p-6 flex flex-col transform -translate-x-full transition-transform duration-300 md:translate-x-0 dark:bg-slate-900 dark:border-slate-800">
            <a href="{{ route('admin.dashboard') }}" class="text-2xl font-black text-brand">FACILITA</a>
            <p class="text-xs text-gray-400 mt-1 dark:text-slate-400">Painel Administrativo</p>

            <nav class="mt-8 space-y-2">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
                </a>
                <a href="{{ route('admin.users') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.users') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="users" class="w-4 h-4"></i> Usuarios
                </a>
                <a href="{{ route('admin.companies') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.companies') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="building-2" class="w-4 h-4"></i> Empresas
                </a>
                <a href="{{ route('admin.pharmacies') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.pharmacies*') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="pill" class="w-4 h-4"></i> Farmácias
                </a>
                <a href="{{ route('admin.pharmacy-orders.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.pharmacy-orders*') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i> Pedidos farmacêuticos
                </a>
                @if (auth()->user()->canManageAdmins())
                    <a href="{{ route('admin.medicines') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.medicines*') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <i data-lucide="pill" class="w-4 h-4"></i> Catálogo de medicamentos
                    </a>
                @endif
                <a href="{{ route('admin.hospitals') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.hospitals*') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="cross" class="w-4 h-4"></i> Hospitais
                </a>
                <a href="{{ route('admin.needy') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.needy') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="heart-handshake" class="w-4 h-4"></i> Necessitados
                </a>
                <a href="{{ route('admin.settings') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.settings') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="settings" class="w-4 h-4"></i> Configuracoes
                </a>
                <a href="{{ route('admin.wallets') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.wallets') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <i data-lucide="wallet" class="w-4 h-4"></i> Carteiras
                </a>
                @if (auth()->user()->canManageAdmins())
                    <a href="{{ route('admin.direct-donations') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.direct-donations*') ? 'bg-orange-50 text-brand font-bold border border-orange-100 dark:bg-slate-800 dark:text-white dark:border-slate-700' : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <i data-lucide="heart-handshake" class="w-4 h-4"></i> Doações diretas
                    </a>
                @endif
            </nav>

            <div class="mt-auto pt-6 border-t border-gray-100 dark:border-slate-800">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-sm text-gray-500 hover:text-brand dark:text-slate-400 dark:hover:text-white">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Voltar ao sistema
                </a>
            </div>
        </aside>

        <div class="md:ml-72">
            <header class="fixed top-0 left-0 right-0 md:left-72 h-16 bg-white border-b border-gray-100 px-4 md:px-8 flex items-center justify-between z-30 dark:bg-slate-900 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <button id="admin-menu-btn" type="button" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <i data-lucide="menu" class="w-4 h-4"></i>
                    </button>
                    <h1 class="text-lg font-bold text-gray-900 dark:text-slate-100">@yield('page_title', 'Admin')</h1>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleTheme()" class="text-gray-500 hover:text-brand transition-colors dark:text-slate-300 dark:hover:text-white">
                        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                        <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
                    </button>
                    <span class="text-sm text-gray-600 dark:text-slate-300">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-lg text-sm font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10">Sair</button>
                    </form>
                </div>
            </header>

            <main class="p-4 md:p-8 pt-20 md:pt-24">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
    <script>
        (function () {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-overlay');
            const toggle = document.getElementById('admin-menu-btn');
            if (!sidebar || !overlay || !toggle) return;

            const open = () => {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            };
            const close = () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            };
            toggle.addEventListener('click', open);
            overlay.addEventListener('click', close);
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768) {
                    overlay.classList.add('hidden');
                    sidebar.classList.remove('-translate-x-full');
                } else {
                    sidebar.classList.add('-translate-x-full');
                }
            });
        })();
    </script>
</body>
</html>
