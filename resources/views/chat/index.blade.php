@extends('layouts.app')

@section('title', 'Mensagens')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Mensagens</h1>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Conversas com compradores e vendedores.</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase tracking-widest text-gray-400 dark:text-slate-500">Total</p>
                <p class="text-2xl font-black text-brand">{{ $conversations->count() }}</p>
            </div>
        </div>
    </section>

    <section class="grid gap-3">
        @forelse ($conversations as $conversation)
            @php
                $other = $conversation->buyer_user_id === auth()->id() ? $conversation->seller : $conversation->buyer;
            @endphp
            <a href="{{ route('chat.show', $conversation) }}" class="bg-white rounded-2xl border border-gray-100 p-4 shadow-sm flex items-center justify-between hover:shadow-md transition-all dark:bg-slate-900/80 dark:border-slate-700/70">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $other?->name ?? 'Usuario' }}</p>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Conversa ativa</p>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500 dark:bg-slate-900/80 dark:border-slate-700/70 dark:text-slate-400">
                Nenhuma conversa iniciada ainda.
            </div>
        @endforelse
    </section>
</div>
@endsection
