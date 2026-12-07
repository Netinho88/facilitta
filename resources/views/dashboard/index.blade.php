@extends('layouts.app')

@section('title', 'Visão Geral')

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    
    <!-- Welcome Header -->
    <div class="flex flex-col md:flex-row justify-between items-end gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Visão Geral</h1>
            <p class="text-gray-500 mt-1">Bem-vindo de volta, {{ Auth::user()->name ?? 'Visitante' }}! Aqui está o resumo das suas atividades.</p>
        </div>
        <div class="flex gap-3">
             <button class="flex items-center gap-2 bg-white border border-gray-200 px-4 py-2 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors">
                <i data-lucide="filter" class="w-4 h-4"></i> Filtros
             </button>
             <button class="flex items-center gap-2 bg-gray-900 text-white px-4 py-2 rounded-xl text-sm font-medium hover:bg-gray-800 transition-colors">
                <i data-lucide="calendar" class="w-4 h-4"></i> Hoje: {{ date('d M') }}
             </button>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
        
        <!-- Left Column -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- Quick Actions Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <!-- Action 1 -->
                <a href="{{ route('needy.index') }}" class="bg-red-50 p-6 rounded-2xl border border-red-100 flex flex-col items-center gap-3 hover:shadow-md transition-all group">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                        <i data-lucide="heart" class="w-6 h-6 text-red-500 fill-current"></i>
                    </div>
                    <span class="font-bold text-gray-800">Doar Agora</span>
                </a>
                
                <!-- Action 2 -->
                <a href="{{ route('blood.index') }}" class="bg-red-50 p-6 rounded-2xl border border-red-100 flex flex-col items-center gap-3 hover:shadow-md transition-all group">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                        <i data-lucide="droplet" class="w-6 h-6 text-red-600 fill-current"></i>
                    </div>
                    <span class="font-bold text-gray-800">Doar Sangue</span>
                </a>

                <!-- Action 3 -->
                <a href="{{ route('companies.index') }}" class="bg-blue-50 p-6 rounded-2xl border border-blue-100 flex flex-col items-center gap-3 hover:shadow-md transition-all group">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                        <i data-lucide="store" class="w-6 h-6 text-blue-600"></i>
                    </div>
                    <span class="font-bold text-gray-800">Empresas</span>
                </a>

                 <!-- Action 4 -->
                <a href="{{ route('wallet.index') }}" class="bg-orange-50 p-6 rounded-2xl border border-orange-100 flex flex-col items-center gap-3 hover:shadow-md transition-all group">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                        <i data-lucide="wallet" class="w-6 h-6 text-brand"></i>
                    </div>
                    <span class="font-bold text-gray-800">Carteira</span>
                </a>
            </div>

            <!-- Impact Chart Placeholder (Chart.js or similar would go here) -->
            <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="font-bold text-lg text-gray-800 flex items-center gap-2">
                        <i data-lucide="trending-up" class="w-5 h-5 text-green-500"></i> Seu Impacto Social
                    </h3>
                    <select class="text-sm border-none bg-gray-50 rounded-lg px-3 py-1 font-medium text-gray-600 outline-none">
                        <option>Últimos 6 meses</option>
                        <option>Este ano</option>
                    </select>
                </div>
                <!-- Placeholder for Chart -->
                <div class="h-64 w-full bg-gray-50 rounded-xl flex items-center justify-center text-gray-400">
                    <p>Gráfico de Impacto (Integrar com Chart.js)</p>
                </div>
            </div>

            <!-- Urgent Section -->
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-lg text-gray-800 flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-red-500"></i> Urgências Próximas
                    </h3>
                    <a href="#" class="text-brand text-sm font-bold hover:underline">Ver tudo</a>
                </div>
                
                <div class="space-y-4">
                    <!-- Card 1 -->
                    <div class="bg-white p-4 rounded-2xl border border-l-4 border-l-red-500 border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition-all cursor-pointer">
                        <div class="flex items-center gap-4">
                             <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <span class="text-lg font-black text-red-600">O-</span>
                             </div>
                             <div>
                                <h4 className="font-bold text-gray-900">Doação de Sangue Urgente</h4>
                                <p className="text-sm text-gray-500">Hospital Josina Machel • <span className="text-red-500 font-medium">Alta Prioridade</span></p>
                             </div>
                        </div>
                        <button class="px-4 py-2 bg-red-50 text-red-600 font-bold rounded-lg text-sm hover:bg-red-100 transition-colors">
                            Verificar
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column (Sidebar Widgets) -->
        <div class="space-y-8">
            
            <!-- Wallet Widget -->
            <div class="bg-gradient-to-br from-gray-900 to-gray-800 p-6 rounded-3xl text-white shadow-xl relative overflow-hidden group cursor-pointer transition-transform hover:scale-[1.02]">
                <div class="absolute top-0 right-0 p-6 opacity-10">
                    <i data-lucide="wallet" class="w-20 h-20"></i>
                </div>
                <div class="relative z-10">
                    <span class="text-sm opacity-70 font-medium">Saldo Disponível</span>
                    <h3 class="text-3xl font-bold mt-1 mb-4">Kz 24.500</h3>
                    <div class="flex gap-2">
                        <button class="flex-1 bg-white/10 hover:bg-white/20 py-2 rounded-lg text-xs font-bold transition-colors">
                            Recarregar
                        </button>
                        <button class="flex-1 bg-brand hover:bg-orange-600 py-2 rounded-lg text-xs font-bold transition-colors shadow-lg shadow-orange-500/20">
                            Transferir
                        </button>
                    </div>
                </div>
            </div>

            <!-- Nearby Companies -->
            <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-gray-800">Perto de Você</h3>
                    <a href="#" class="text-xs text-gray-400 hover:text-brand">Ver mapa</a>
                </div>
                <div class="space-y-4">
                    @foreach([
                        ['name' => 'Farmácia Central', 'dist' => '0.5km', 'cat' => 'S', 'color' => 'bg-green-100 text-green-600'],
                        ['name' => 'Super Kero', 'dist' => '1.2km', 'cat' => 'M', 'color' => 'bg-blue-100 text-blue-600']
                    ] as $place)
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold {{ $place['color'] }}">
                                    {{ $place['cat'] }}
                                </div>
                                <div>
                                    <div class="text-sm font-bold text-gray-900">{{ $place['name'] }}</div>
                                    <div class="text-xs text-gray-400">{{ $place['dist'] }}</div>
                                </div>
                            </div>
                            <button class="w-8 h-8 rounded-full bg-gray-50 flex items-center justify-center text-gray-400 hover:bg-brand hover:text-white transition-colors">
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
