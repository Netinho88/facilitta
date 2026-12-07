@extends('layouts.app')

@section('title', 'Dashboard Hospital')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if (auth()->user()->hospital && auth()->user()->hospital->status !== 'aprovado')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Seu cadastro esta em analise pela equipe.
        </div>
    @endif

    <section class="rounded-3xl border border-red-100 bg-gradient-to-r from-red-600 to-rose-600 text-white p-8">
        <p class="text-xs font-bold tracking-[0.2em] uppercase text-white/85">Dashboard Hospital</p>
        <h1 class="text-3xl font-black mt-2">Operacoes Clinicas</h1>
        <p class="text-sm text-white/90 mt-2">
            Estrutura base preparada para os modulos de saude do Facilita Vida.
        </p>
    </section>

    <section class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
        <article class="bg-white rounded-2xl border border-gray-100 p-5"><h2 class="font-bold text-gray-900">Especialistas</h2></article>
        <article class="bg-white rounded-2xl border border-gray-100 p-5"><h2 class="font-bold text-gray-900">Estoque sangue</h2></article>
        <article class="bg-white rounded-2xl border border-gray-100 p-5"><h2 class="font-bold text-gray-900">Emergencias</h2></article>
        <article class="bg-white rounded-2xl border border-gray-100 p-5"><h2 class="font-bold text-gray-900">Agendamentos</h2></article>
        <article class="bg-white rounded-2xl border border-gray-100 p-5"><h2 class="font-bold text-gray-900">Teleconsulta</h2></article>
        <article class="bg-white rounded-2xl border border-gray-100 p-5"><h2 class="font-bold text-gray-900">Logs</h2></article>
    </section>
</div>
@endsection
