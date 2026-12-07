<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Facilita — {{ $pharmacy->company->company_name ?? 'Farmácia' }} · @yield('title', 'Painel')</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
<div class="min-h-screen lg:flex">
    <div class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"></div>
    <aside class="fixed inset-y-0 left-0 z-50 flex w-[min(18rem,88vw)] flex-col bg-slate-950 text-slate-100 transition-transform lg:static lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="border-b border-white/10 px-5 py-5"><p class="text-[10px] font-bold uppercase tracking-[0.24em] text-orange-300">Facilita</p><p class="mt-1 text-lg font-black">Gestão de Farmácia</p></div>
        <nav class="flex-1 space-y-1 p-4" aria-label="Navegação da farmácia">
            <a href="{{ route('pharmacy.dashboard') }}" class="block rounded-xl px-3 py-3 text-sm font-semibold {{ request()->routeIs('pharmacy.dashboard') ? 'bg-orange-600 text-white' : 'text-slate-300 hover:bg-white/10' }}">Visão geral</a>
            <a href="{{ route('pharmacy.inventory') }}" class="block rounded-xl px-3 py-3 text-sm font-semibold {{ request()->routeIs('pharmacy.inventory*') ? 'bg-orange-600 text-white' : 'text-slate-300 hover:bg-white/10' }}">Catálogo e stock</a>
            <a href="{{ route('medicines.index') }}" class="block rounded-xl px-3 py-3 text-sm font-semibold text-slate-300 hover:bg-white/10">Ver comparação pública</a>
            <a href="{{ route('orders.sales') }}" class="block rounded-xl px-3 py-3 text-sm font-semibold text-slate-300 hover:bg-white/10">Pedidos e vendas</a>
            <a href="{{ route('profile.public', auth()->user()) }}" class="block rounded-xl px-3 py-3 text-sm font-semibold text-slate-300 hover:bg-white/10">Perfil da farmácia</a>
        </nav>
        <div class="border-t border-white/10 p-4"><a href="{{ route('dashboard') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-300 hover:bg-white/10">Voltar ao Facilita</a></div>
    </aside>
    <main class="min-w-0 flex-1">
        <header class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6">
            <div class="flex items-center gap-3"><button type="button" class="rounded-xl border p-2 lg:hidden" @click="sidebarOpen = true" aria-label="Abrir menu">☰</button><div><p class="text-sm font-semibold text-slate-500">{{ $pharmacy->company->company_name ?? 'Farmácia' }}</p><h1 class="text-lg font-black">@yield('title', 'Painel da farmácia')</h1></div></div>
            <span class="hidden rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 sm:inline-flex">Farmácia aprovada</span>
        </header>
        <div class="mx-auto w-full max-w-[1600px] space-y-5 p-4 sm:p-6 lg:p-8">
            @include('components.email-verification-notice')
            @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
