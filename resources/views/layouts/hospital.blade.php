<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Facilita — {{ $hospital->nome_oficial ?? 'Hospital' }} · @yield('title', 'Painel')</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen lg:flex">
        <div class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"></div>

        <aside class="fixed inset-y-0 left-0 z-50 flex w-[min(18rem,88vw)] flex-col overflow-y-auto bg-slate-950 text-slate-100 shadow-2xl transition-transform duration-200 lg:static lg:translate-x-0 lg:shadow-none"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="border-b border-white/10 px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-red-300">Facilita</p>
                        <p class="mt-1 text-lg font-black">Sistema Hospitalar</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 lg:hidden" @click="sidebarOpen = false" aria-label="Fechar menu">×</button>
                </div>
            </div>

            <nav class="flex-1 space-y-1 p-4" aria-label="Navegação hospitalar">
                <p class="px-3 pb-2 pt-1 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Área institucional</p>
                <a href="{{ route('hospital.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.dashboard') ? 'bg-red-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span aria-hidden="true">⌂</span>Visão geral
                </a>
                <a href="{{ route('hospital.emergencies.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.emergencies*') ? 'bg-red-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span aria-hidden="true">!</span>Emergências e matching
                </a>
                <a href="{{ route('hospital.blood-stocks.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.blood-stocks*') ? 'bg-red-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span aria-hidden="true">◉</span>Estoque de sangue
                </a>
                <a href="{{ route('hospital.blood-groups') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.blood-groups') ? 'bg-red-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span aria-hidden="true">♥</span>Grupos sanguíneos
                </a>

                <p class="px-3 pb-2 pt-5 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Operação</p>
                <a href="{{ route('hospital.specialists.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.specialists*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Especialistas</a>
                <a href="{{ route('hospital.appointments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.appointments*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Agendamentos</a>
                <a href="{{ route('hospital.teleconsultations.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.teleconsultations*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Teleconsultas</a>
                <a href="{{ route('hospital.logs') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.logs') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Logs de atividade</a>
                <a href="{{ route('hospital.settings') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('hospital.settings') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Perfil e informações</a>
            </nav>

            <div class="border-t border-white/10 p-4 space-y-2">
                <a href="{{ route('hospital.public', $hospital->id ?? auth()->user()->hospital->id) }}" target="_blank" rel="noopener" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-300 hover:bg-white/10 hover:text-white">Perfil público</a>
                <a href="{{ route('facilita-vida.index') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-300 hover:bg-white/10 hover:text-white">Voltar ao Facilita</a>
            </div>
        </aside>

        <main class="min-w-0 flex-1">
            <header class="sticky top-0 z-30 flex h-20 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" class="rounded-xl border border-slate-200 p-2.5 text-slate-700 lg:hidden" @click="sidebarOpen = true" aria-label="Abrir menu">☰</button>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-500">{{ $hospital->nome_oficial ?? 'Hospital' }}</p>
                        <h1 class="truncate text-lg font-black text-slate-900">@yield('title', 'Painel institucional')</h1>
                    </div>
                </div>
                <div class="hidden items-center gap-2 rounded-full border border-red-100 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 sm:flex">
                    <span class="h-2 w-2 rounded-full bg-red-500"></span>Área hospitalar
                </div>
            </header>

            <div class="mx-auto w-full max-w-[1600px] p-4 sm:p-6 lg:p-8">
                @include('components.email-verification-notice')
            @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
