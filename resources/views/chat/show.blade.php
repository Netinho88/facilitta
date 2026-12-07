@extends('layouts.app')

@section('title', 'Chat')

@section('content')
@php
    $other = $conversation->buyer_user_id === auth()->id() ? $conversation->seller : $conversation->buyer;
@endphp
<div class="max-w-5xl mx-auto space-y-6" x-data="{ lastId: {{ $messages->last()->id ?? 0 }}, loading: false }">
    <section class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black text-gray-900 dark:text-white">{{ $other?->name ?? 'Usuario' }}</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400">Chat em tempo real (polling)</p>
            </div>
            <a href="{{ route('chat.index') }}" class="text-sm font-semibold text-gray-500 hover:text-brand">Voltar</a>
        </div>
    </section>

    <section class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm h-[520px] flex flex-col dark:bg-slate-900/80 dark:border-slate-700/70">
        <div id="chat-messages" class="flex-1 overflow-y-auto space-y-3 pr-2">
            @foreach ($messages as $message)
                <div class="flex {{ $message->sender_user_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                    <div class="{{ $message->sender_user_id === auth()->id() ? 'bg-brand text-white' : 'bg-gray-100 text-gray-800 dark:bg-slate-800 dark:text-slate-100' }} px-4 py-2 rounded-2xl max-w-[70%] text-sm relative group">
                        {{ $message->content }}
                        @if ($message->sender_user_id === auth()->id())
                            <button type="button"
                                class="absolute -right-2 -top-2 w-6 h-6 rounded-full bg-white text-gray-500 shadow-md flex items-center justify-center opacity-0 group-hover:opacity-100 transition"
                                onclick="deleteMessage({{ $message->id }}, this)">
                                <i data-lucide="trash-2" class="w-3 h-3"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <form id="chat-form" class="mt-4 flex items-center gap-2">
            @csrf
            <input type="text" id="chat-input" class="flex-1 px-4 py-3 rounded-2xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand dark:border-slate-700 dark:bg-slate-900/70 dark:text-slate-100" placeholder="Escreva sua mensagem...">
            <button type="submit" class="px-4 py-3 rounded-2xl bg-brand text-white font-semibold hover:bg-orange-600">Enviar</button>
        </form>
    </section>
</div>

<script>
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');

    function appendMessage(content, isMine, messageId = null) {
        const wrapper = document.createElement('div');
        wrapper.className = `flex ${isMine ? 'justify-end' : 'justify-start'}`;
        const bubble = document.createElement('div');
        bubble.className = isMine
            ? 'bg-brand text-white px-4 py-2 rounded-2xl max-w-[70%] text-sm'
            : 'bg-gray-100 text-gray-800 dark:bg-slate-800 dark:text-slate-100 px-4 py-2 rounded-2xl max-w-[70%] text-sm';
        bubble.textContent = content;
        if (isMine && messageId) {
            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'absolute -right-2 -top-2 w-6 h-6 rounded-full bg-white text-gray-500 shadow-md flex items-center justify-center';
            del.innerHTML = '<i data-lucide="trash-2" class="w-3 h-3"></i>';
            del.onclick = () => deleteMessage(messageId, del);
            bubble.classList.add('relative');
            bubble.appendChild(del);
        }
        wrapper.appendChild(bubble);
        chatMessages.appendChild(wrapper);
        chatMessages.scrollTop = chatMessages.scrollHeight;
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    async function pollMessages() {
        try {
            const res = await fetch(`{{ route('chat.poll', $conversation) }}?after=${window.chatLastId || 0}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            (data.messages || []).forEach((msg) => {
                appendMessage(msg.content, msg.sender_id === {{ auth()->id() }}, msg.id);
                window.chatLastId = msg.id;
            });
        } catch (e) {}
        setTimeout(pollMessages, 3000);
    }

    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const content = chatInput.value.trim();
        if (!content) return;
        const res = await fetch(`{{ route('chat.send', $conversation) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ content }),
        });
        if (res.ok) {
            const data = await res.json();
            appendMessage(content, true, data?.id || null);
            if (data?.id) {
                window.chatLastId = data.id;
            }
            chatInput.value = '';
        }
    });

    async function deleteMessage(messageId, button) {
        if (!messageId) return;
        if (button) button.disabled = true;
        try {
            const res = await fetch(`{{ url('/dashboard/chat/messages') }}/${messageId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            if (!res.ok) throw new Error('Falha');
            const bubble = button.closest('.relative');
            if (bubble) {
                bubble.parentElement?.remove();
            }
        } catch (e) {}
    }

    chatMessages.scrollTop = chatMessages.scrollHeight;
    window.chatLastId = {{ $messages->last()->id ?? 0 }};
    setTimeout(pollMessages, 3000);
</script>
@endsection
