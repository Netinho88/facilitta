@extends('layouts.app')

@section('title', 'Dashboard Empresa')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <section class="rounded-3xl border border-blue-100 bg-gradient-to-r from-blue-600 to-cyan-600 text-white p-8">
        <p class="text-xs font-bold tracking-[0.2em] uppercase text-white/85">Dashboard Empresa</p>
        <h1 class="text-3xl font-black mt-2">Gestao Comercial</h1>
        <p class="text-sm text-white/90 mt-2">
            Painel dedicado para operacoes da empresa. Use o menu lateral para produtos, vendas e carteira.
        </p>
    </section>

    <section class="grid md:grid-cols-3 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5">
            <p class="text-xs uppercase tracking-wider text-gray-500">Produtos</p>
            <p class="text-2xl font-black text-gray-900 mt-2">Pronto</p>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5">
            <p class="text-xs uppercase tracking-wider text-gray-500">Vendas</p>
            <p class="text-2xl font-black text-gray-900 mt-2">Pronto</p>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5">
            <p class="text-xs uppercase tracking-wider text-gray-500">Carteira</p>
            <p class="text-2xl font-black text-gray-900 mt-2">Pronto</p>
        </div>
    </section>
</div>
@endsection
