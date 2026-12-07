@extends('layouts.app')

@section('title', 'Entretenimento')

@section('content')
<div class="max-w-7xl mx-auto space-y-8" x-data="{ tab: 'todos' }">
    <section class="rounded-3xl p-8 md:p-10 text-gray-900 shadow-lg shadow-orange-100 border border-orange-200/70 relative overflow-hidden bg-cover bg-center" style="background-image: linear-gradient(120deg, rgba(255,247,237,0.84), rgba(255,237,213,0.78), rgba(255,251,235,0.84)), url('https://images.unsplash.com/photo-1760092189903-dce3e898dacf?auto=format&fit=crop&fm=jpg&q=80&w=1920');">
        <div class="absolute -right-12 -top-12 w-56 h-56 bg-white/20 rounded-full blur-2xl"></div>
        <div class="absolute -left-10 -bottom-10 w-56 h-56 bg-black/10 rounded-full blur-2xl"></div>

        <div class="relative grid md:grid-cols-2 gap-8 items-center">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/70 border border-orange-200 text-xs font-bold tracking-wide">
                    <i data-lucide="clapperboard" class="w-4 h-4"></i>
                    TALENTOS FACILITA
                </span>
                <h1 class="text-3xl md:text-5xl font-black leading-tight">Um espaco para mostrar talento, relaxar e se divertir.</h1>
                <p class="text-gray-700 text-sm md:text-base">
                    Publique videos curtos, reaja aos criadores, partilhe com amigos, comente e ajude quem precisa.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white/70 border border-orange-200/70 rounded-2xl p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-wider text-gray-600">Videos hoje</p>
                    <p class="text-2xl font-black mt-1">96</p>
                </div>
                <div class="bg-white/70 border border-orange-200/70 rounded-2xl p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-wider text-gray-600">Criadores ativos</p>
                    <p class="text-2xl font-black mt-1">31</p>
                </div>
                <div class="bg-white/70 border border-orange-200/70 rounded-2xl p-4 backdrop-blur col-span-2">
                    <p class="text-xs uppercase tracking-wider text-gray-600">Em destaque</p>
                    <p class="text-lg font-bold mt-1">Danca, humor, musica e servicos locais.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="flex flex-wrap gap-2">
        <button @click="tab='todos'" :class="tab === 'todos' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold">Todos</button>
        <button @click="tab='musica'" :class="tab === 'musica' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold">Musica</button>
        <button @click="tab='humor'" :class="tab === 'humor' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold">Humor</button>
        <button @click="tab='danca'" :class="tab === 'danca' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold">Danca</button>
        <button @click="tab='servicos'" :class="tab === 'servicos' ? 'bg-brand text-white border-brand' : 'bg-white text-gray-600 border-gray-200'" class="px-4 py-2 rounded-full border text-sm font-bold">Servicos</button>
    </section>

    <section class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            <article x-show="tab === 'todos' || tab === 'musica'" x-transition class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="aspect-video bg-gradient-to-br from-orange-100 to-amber-100 flex items-center justify-center">
                    <div class="w-16 h-16 rounded-full bg-white/90 text-brand flex items-center justify-center shadow-lg">
                        <i data-lucide="play" class="w-7 h-7 ml-1"></i>
                    </div>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase text-brand">Musica</p>
                            <h3 class="font-bold text-lg text-gray-900">Cover ao vivo de kizomba no bairro Benfica</h3>
                            <p class="text-sm text-gray-500 mt-1">@ana_voz - ha 15 min</p>
                        </div>
                        <span class="text-xs px-2 py-1 rounded-lg bg-orange-50 text-orange-600 font-bold">Tendencia</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-orange-50 hover:text-brand transition-colors flex items-center justify-center gap-2"><i data-lucide="heart" class="w-4 h-4"></i> Reagir</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-blue-50 hover:text-blue-600 transition-colors flex items-center justify-center gap-2"><i data-lucide="message-circle" class="w-4 h-4"></i> Comentar</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-green-50 hover:text-green-600 transition-colors flex items-center justify-center gap-2"><i data-lucide="share-2" class="w-4 h-4"></i> Partilhar</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-900 text-white font-semibold text-sm hover:bg-gray-800 transition-colors flex items-center justify-center gap-2"><i data-lucide="hand-heart" class="w-4 h-4"></i> Ajudar</button>
                    </div>
                </div>
            </article>

            <article x-show="tab === 'todos' || tab === 'humor'" x-transition class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="aspect-video bg-gradient-to-br from-blue-100 to-cyan-100 flex items-center justify-center">
                    <div class="w-16 h-16 rounded-full bg-white/90 text-blue-600 flex items-center justify-center shadow-lg">
                        <i data-lucide="play" class="w-7 h-7 ml-1"></i>
                    </div>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase text-blue-600">Humor</p>
                            <h3 class="font-bold text-lg text-gray-900">Sketch com situacoes do dia a dia em Luanda</h3>
                            <p class="text-sm text-gray-500 mt-1">@muleque_riso - ha 1 h</p>
                        </div>
                        <span class="text-xs px-2 py-1 rounded-lg bg-blue-50 text-blue-600 font-bold">Popular</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-orange-50 hover:text-brand transition-colors flex items-center justify-center gap-2"><i data-lucide="laugh" class="w-4 h-4"></i> Reagir</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-blue-50 hover:text-blue-600 transition-colors flex items-center justify-center gap-2"><i data-lucide="message-circle" class="w-4 h-4"></i> Comentar</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-green-50 hover:text-green-600 transition-colors flex items-center justify-center gap-2"><i data-lucide="share-2" class="w-4 h-4"></i> Partilhar</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-900 text-white font-semibold text-sm hover:bg-gray-800 transition-colors flex items-center justify-center gap-2"><i data-lucide="hand-heart" class="w-4 h-4"></i> Ajudar</button>
                    </div>
                </div>
            </article>

            <article x-show="tab === 'todos' || tab === 'servicos'" x-transition class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="aspect-video bg-gradient-to-br from-emerald-100 to-lime-100 flex items-center justify-center">
                    <div class="w-16 h-16 rounded-full bg-white/90 text-emerald-600 flex items-center justify-center shadow-lg">
                        <i data-lucide="play" class="w-7 h-7 ml-1"></i>
                    </div>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase text-emerald-600">Servicos</p>
                            <h3 class="font-bold text-lg text-gray-900">Demonstracao de pintura residencial rapida</h3>
                            <p class="text-sm text-gray-500 mt-1">@paulo_pintor - ha 2 h</p>
                        </div>
                        <span class="text-xs px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold">Disponivel</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-orange-50 hover:text-brand transition-colors flex items-center justify-center gap-2"><i data-lucide="thumbs-up" class="w-4 h-4"></i> Reagir</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-blue-50 hover:text-blue-600 transition-colors flex items-center justify-center gap-2"><i data-lucide="message-circle" class="w-4 h-4"></i> Comentar</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-50 text-gray-700 font-semibold text-sm hover:bg-green-50 hover:text-green-600 transition-colors flex items-center justify-center gap-2"><i data-lucide="share-2" class="w-4 h-4"></i> Partilhar</button>
                        <button class="px-3 py-2 rounded-xl bg-gray-900 text-white font-semibold text-sm hover:bg-gray-800 transition-colors flex items-center justify-center gap-2"><i data-lucide="hand-heart" class="w-4 h-4"></i> Ajudar</button>
                    </div>
                </div>
            </article>
        </div>

        <aside class="space-y-6">
            <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                <h3 class="text-sm font-bold text-gray-800 mb-4">Criadores em alta</h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-orange-100 text-brand font-bold flex items-center justify-center">A</div>
                            <span class="text-sm font-semibold text-gray-700">@ana_voz</span>
                        </div>
                        <button class="text-xs font-bold text-brand hover:underline">Seguir</button>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center">M</div>
                            <span class="text-sm font-semibold text-gray-700">@muleque_riso</span>
                        </div>
                        <button class="text-xs font-bold text-brand hover:underline">Seguir</button>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center">P</div>
                            <span class="text-sm font-semibold text-gray-700">@paulo_pintor</span>
                        </div>
                        <button class="text-xs font-bold text-brand hover:underline">Seguir</button>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-gray-900 to-gray-700 rounded-3xl p-6 text-white shadow-xl">
                <p class="text-xs uppercase tracking-wider text-gray-300">Participe</p>
                <h3 class="text-xl font-bold mt-1">Publique seu video</h3>
                <p class="text-sm text-gray-300 mt-2">Mostre seu talento, atraia clientes e receba apoio da comunidade.</p>
                <button class="mt-4 px-4 py-2 rounded-xl bg-white/15 border border-white/20 text-sm font-bold hover:bg-white/25 transition-colors">
                    Enviar video
                </button>
            </div>
        </aside>
    </section>
</div>
@endsection
