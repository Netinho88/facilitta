<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Facilita - Panorama do Sistema</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    <script>
        tailwind.config = {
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
</head>
<body class="font-sans text-gray-800 bg-gray-50" x-data="{ mobileMenuOpen: false, authModalOpen: false }">

    <nav class="fixed top-0 w-full bg-white/90 backdrop-blur-md z-50 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <span class="text-2xl font-bold text-brand">FACILITA</span>

                <div class="hidden md:flex items-center space-x-8">
                    <a href="#resumo" class="text-gray-600 hover:text-brand transition-colors">Resumo</a>
                    <a href="#categorias" class="text-gray-600 hover:text-brand transition-colors">Categorias</a>
                    <a href="#feed" class="text-gray-600 hover:text-brand transition-colors">Feed</a>
                    <a href="{{ route('login') }}" class="text-gray-900 font-medium hover:text-brand">Login</a>
                    <a href="{{ route('register') }}" class="bg-brand text-white px-5 py-2 rounded-full font-medium hover:bg-orange-600 transition-colors">
                        Criar Conta
                    </a>
                </div>

                <div class="md:hidden flex items-center">
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="text-gray-600">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>
        </div>

        <div x-show="mobileMenuOpen" class="md:hidden bg-white border-t border-gray-100 p-4 space-y-4" x-cloak>
            <a href="#resumo" class="block text-gray-600">Resumo</a>
            <a href="#categorias" class="block text-gray-600">Categorias</a>
            <a href="#feed" class="block text-gray-600">Feed</a>
            <a href="{{ route('login') }}" class="block w-full text-left text-gray-900 font-medium">Login</a>
            <a href="{{ route('register') }}" class="block w-full text-center bg-brand text-white py-2 rounded-lg">Criar Conta</a>
        </div>
    </nav>
    <!-- Hero Section -->
    <section class="pt-32 pb-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-orange-50 border border-orange-100 text-brand text-xs font-bold tracking-wide mb-6">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    PLATAFORMA SOCIAL INTELIGENTE
                </span>

                <h1 class="text-4xl md:text-6xl font-black leading-[1.05] mb-6 text-gray-900">
                    Conectando pessoas, empresas e <span class="text-brand">solidariedade</span> em tempo real.
                </h1>

                <p class="text-lg md:text-xl text-gray-500 mb-8 leading-relaxed max-w-2xl">
                    O Facilita reúne ajuda humanitária, comércio local e serviços essenciais em uma única experiência simples, rápida e acessível.
                </p>

                <div class="flex flex-col sm:flex-row gap-4 mb-8">
                    <a href="{{ route('register') }}" class="flex items-center justify-center gap-2 bg-brand text-white px-8 py-4 rounded-full text-lg font-bold hover:bg-orange-600 transition-all shadow-xl shadow-orange-500/20">
                        Começar Agora <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </a>
                    <a href="#categorias" class="flex items-center justify-center gap-2 bg-white text-gray-700 border border-gray-200 px-8 py-4 rounded-full text-lg font-bold hover:bg-gray-50 transition-all">
                        Explorar Categorias
                    </a>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <p class="text-xs text-gray-500">Acoes hoje</p>
                        <p class="text-2xl font-black text-gray-900">+1.2k</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <p class="text-xs text-gray-500">Empresas ativas</p>
                        <p class="text-2xl font-black text-gray-900">142</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <p class="text-xs text-gray-500">Pedidos urgentes</p>
                        <p class="text-2xl font-black text-brand">23</p>
                    </div>
                </div>
            </div>

            <div class="relative">
                <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-orange-100 bg-white">
                    <div class="bg-brand text-white p-6">
                        <p class="text-xs uppercase tracking-wider text-white/80">Painel Facilita</p>
                        <h3 class="text-2xl font-black mt-1">Tudo em um unico lugar</h3>
                    </div>

                    <div class="p-6 bg-gradient-to-b from-orange-50/60 to-white">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                                <i data-lucide="heart" class="w-7 h-7 text-rose-500 mb-2"></i>
                                <div class="font-bold text-gray-800">Doacoes</div>
                                <div class="text-xs text-gray-500">Conecte-se com quem precisa</div>
                            </div>
                            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm mt-6">
                                <i data-lucide="briefcase" class="w-7 h-7 text-blue-500 mb-2"></i>
                                <div class="font-bold text-gray-800">Servicos</div>
                                <div class="text-xs text-gray-500">Profissionais locais</div>
                            </div>
                            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                                <i data-lucide="droplet" class="w-7 h-7 text-red-600 mb-2"></i>
                                <div class="font-bold text-gray-800">Sangue</div>
                                <div class="text-xs text-gray-500">Salve vidas hoje</div>
                            </div>
                            <div class="bg-brand p-4 rounded-2xl shadow-lg text-white mt-6">
                                <i data-lucide="user" class="w-7 h-7 mb-2"></i>
                                <div class="font-bold">Perfil</div>
                                <div class="text-xs text-white/85">Gerencie sua conta</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="resumo" class="pb-10 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Necessitados</p><p class="text-2xl font-black text-rose-600">86</p></div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Pedidos de sangue</p><p class="text-2xl font-black text-red-600">23</p></div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Empresas proximas</p><p class="text-2xl font-black text-blue-600">142</p></div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Prestadores</p><p class="text-2xl font-black text-emerald-600">59</p></div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Videos/talentos</p><p class="text-2xl font-black text-amber-600">214</p></div>
        </div>
    </section>

    <section id="categorias" class="pb-10 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Destaques por categoria</h2>
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl border border-rose-100 p-5">
                <p class="text-xs font-bold text-rose-600 uppercase">Necessitados</p>
                <h3 class="font-bold text-lg mt-1">Familia precisa de alimentos e medicamentos</h3>
                <p class="text-sm text-gray-500 mt-2">Publicado ha 20 min</p>
                <button @click="authModalOpen = true" class="mt-4 w-full py-2.5 rounded-xl bg-rose-600 text-white font-bold">Ajudar</button>
            </div>
            <div class="bg-white rounded-2xl border border-red-100 p-5">
                <p class="text-xs font-bold text-red-600 uppercase">Doacao de sangue</p>
                <h3 class="font-bold text-lg mt-1">Hospital central solicita O- e AB-</h3>
                <p class="text-sm text-gray-500 mt-2">Atualizado agora</p>
                <button @click="authModalOpen = true" class="mt-4 w-full py-2.5 rounded-xl bg-red-600 text-white font-bold">Quero doar</button>
            </div>
            <div class="bg-white rounded-2xl border border-blue-100 p-5">
                <p class="text-xs font-bold text-blue-600 uppercase">Empresas e servicos</p>
                <h3 class="font-bold text-lg mt-1">Farmacias e clinicas em atendimento noturno</h3>
                <p class="text-sm text-gray-500 mt-2">Empresas num raio de 3km</p>
                <button @click="authModalOpen = true" class="mt-4 w-full py-2.5 rounded-xl bg-blue-600 text-white font-bold">Explorar</button>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-100 p-5">
                <p class="text-xs font-bold text-emerald-600 uppercase">Prestadores</p>
                <h3 class="font-bold text-lg mt-1">Canalizador, eletricista e tecnico disponiveis</h3>
                <p class="text-sm text-gray-500 mt-2">Com avaliacao acima de 4.5</p>
                <button @click="authModalOpen = true" class="mt-4 w-full py-2.5 rounded-xl bg-emerald-600 text-white font-bold">Contratar</button>
            </div>
            <div class="bg-white rounded-2xl border border-amber-100 p-5">
                <p class="text-xs font-bold text-amber-700 uppercase">Entretenimento</p>
                <h3 class="font-bold text-lg mt-1">Videos de talentos em alta no dia</h3>
                <p class="text-sm text-gray-500 mt-2">Musica, humor e danca local</p>
                <button @click="authModalOpen = true" class="mt-4 w-full py-2.5 rounded-xl bg-amber-500 text-white font-bold">Assistir e reagir</button>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-xs font-bold text-gray-700 uppercase">Carteira digital</p>
                <h3 class="font-bold text-lg mt-1">Transferencias e pagamentos simplificados</h3>
                <p class="text-sm text-gray-500 mt-2">Transacoes seguras no app</p>
                <button @click="authModalOpen = true" class="mt-4 w-full py-2.5 rounded-xl bg-gray-900 text-white font-bold">Usar carteira</button>
            </div>
        </div>
    </section>

    <section id="feed" class="pb-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto bg-orange-100 rounded-3xl">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Feed publico do sistema</h2>
        <div class="space-y-4">
            <div class="bg-white rounded-2xl border border-gray-100 p-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold text-rose-600 uppercase">Necessitados</p>
                    <h3 class="font-bold">Pedido de cestas basicas para 12 familias</h3>
                    <p class="text-sm text-gray-500">Bairro Cacuaco - ha 32 min</p>
                </div>
                <button @click="authModalOpen = true" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 font-bold">Ajudar</button>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold text-red-600 uppercase">Sangue</p>
                    <h3 class="font-bold">Clinica Girassol precisa de B+ com urgencia</h3>
                    <p class="text-sm text-gray-500">Centro - ha 18 min</p>
                </div>
                <button @click="authModalOpen = true" class="px-4 py-2 rounded-xl bg-red-50 text-red-600 font-bold">Doar</button>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold text-amber-600 uppercase">Entretenimento</p>
                    <h3 class="font-bold">Novo video: batalha de danca solidaria</h3>
                    <p class="text-sm text-gray-500">Talatona - ha 8 min</p>
                </div>
                <button @click="authModalOpen = true" class="px-4 py-2 rounded-xl bg-amber-50 text-amber-700 font-bold">Reagir</button>
            </div>
        </div>
    </section>

    <div x-show="authModalOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" @click="authModalOpen = false"></div>
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 border border-gray-100 shadow-2xl">
            <h3 class="text-xl font-bold text-gray-900">Acao protegida</h3>
            <p class="text-gray-600 mt-2">Para executar qualquer acao, primeiro voce precisa entrar ou criar uma conta.</p>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <a href="{{ route('login') }}" class="text-center py-2.5 rounded-xl border border-gray-200 font-semibold text-gray-700 hover:bg-gray-50">Fazer login</a>
                <a href="{{ route('register') }}" class="text-center py-2.5 rounded-xl bg-brand text-white font-semibold hover:bg-orange-600">Criar conta</a>
                <a href="{{ route('auth.google.redirect') }}" class="text-center py-2.5 rounded-xl border border-gray-200 font-semibold text-gray-700 hover:bg-gray-50">Continuar com Google</a>
            </div>
        </div>
    </div>

    <footer class="bg-white border-t border-gray-100 py-10">
        <div class="max-w-7xl mx-auto px-4 flex flex-col md:flex-row justify-between items-center gap-4">
            <span class="text-2xl font-bold text-brand">FACILITA</span>
            <div class="text-gray-400 text-sm">&copy; {{ date('Y') }} Facilita Angola. Todos os direitos reservados.</div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
