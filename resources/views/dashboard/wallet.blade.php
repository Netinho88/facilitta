@extends('layouts.app')

@section('title', 'Carteira Digital')

@section('content')
<div class="max-w-4xl mx-auto space-y-8">
    <div class="flex items-center justify-between">
         <h2 class="text-2xl font-bold text-gray-800">Carteira Digital</h2>
         <button class="text-sm text-brand font-medium hover:underline">Configurações</button>
    </div>

    <div class="grid md:grid-cols-2 gap-8">
        <!-- Card Visual -->
        <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden">
            <div class="absolute top-0 right-0 p-8 opacity-10">
                <i data-lucide="wallet" class="w-32 h-32"></i>
            </div>
            
            <div class="relative z-10 flex flex-col justify-between h-48">
                <div class="flex justify-between items-start">
                    <span class="font-mono opacity-70">Saldo Atual</span>
                    <span class="font-bold tracking-widest text-lg">FACILITA</span>
                </div>
                
                <div>
                    <h3 class="text-4xl font-bold mb-2">AOA {{ number_format($wallet->balance_available ?? 0, 2, ',', '.') }}</h3>
                    <div class="flex items-center gap-2 text-sm text-green-400">
                        <i data-lucide="arrow-up-right" class="w-4 h-4"></i> +12% este mês
                    </div>
                </div>

                <div class="flex justify-between items-end">
                    <div class="font-mono text-sm opacity-70">
                        **** **** **** 4289
                    </div>
                    <div class="text-sm">{{ auth()->user()->name ?? 'Usuario' }}</div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="grid grid-cols-2 gap-4">
            <button class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col items-center justify-center gap-3 group">
                <div class="w-12 h-12 bg-green-50 rounded-full flex items-center justify-center group-hover:bg-green-100 transition-colors">
                    <i data-lucide="arrow-down-left" class="w-6 h-6 text-green-600"></i>
                </div>
                <span class="font-bold text-gray-800">Depositar</span>
            </button>
             <button class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col items-center justify-center gap-3 group">
                <div class="w-12 h-12 bg-orange-50 rounded-full flex items-center justify-center group-hover:bg-orange-100 transition-colors">
                    <i data-lucide="arrow-up-right" class="w-6 h-6 text-brand"></i>
                </div>
                <span class="font-bold text-gray-800">Transferir</span>
            </button>
             <button class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col items-center justify-center gap-3 group">
                <div class="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center group-hover:bg-blue-100 transition-colors">
                    <i data-lucide="credit-card" class="w-6 h-6 text-blue-600"></i>
                </div>
                <span class="font-bold text-gray-800">Pagar</span>
            </button>
             <button class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col items-center justify-center gap-3 group">
                <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center group-hover:bg-gray-100 transition-colors">
                    <i data-lucide="history" class="w-6 h-6 text-gray-600"></i>
                </div>
                <span class="font-bold text-gray-800">Histórico</span>
            </button>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-gray-100 p-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h3 class="font-bold text-lg text-gray-800">Seguran&ccedil;a da Carteira</h3>
                <p class="text-sm text-gray-500">Defina um PIN de 4 a 6 d&iacute;gitos para autorizar compras e doa&ccedil;&otilde;es.</p>
            </div>
            @if ($wallet->pin_hash)
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-green-50 text-green-700 border border-green-100">PIN configurado</span>
            @else
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-orange-50 text-brand border border-orange-100">PIN n&atilde;o definido</span>
            @endif
        </div>
        <form method="POST" action="{{ route('wallet.pin') }}" class="mt-4 grid md:grid-cols-[1fr_1fr_auto] gap-3 wallet-pin-form">
            @csrf
            @if ($wallet->pin_hash)
                <div>
                    <label class="text-xs font-semibold text-gray-500 uppercase tracking-widest">PIN atual</label>
                    <input
                        type="password"
                        name="current_pin"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        minlength="4"
                        maxlength="6"
                        placeholder="Digite o PIN atual"
                        class="mt-2 w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-brand"
                        required
                    >
                </div>
            @endif
            <div>
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-widest">PIN da carteira</label>
                <input
                    type="password"
                    name="pin"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    minlength="4"
                    maxlength="6"
                    placeholder="Digite 4 a 6 d&iacute;gitos"
                    class="mt-2 w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-brand"
                    required
                >
            </div>

            <div class="md:col-span-3 mt-2 grid grid-cols-1 gap-2">
                <div class="flex gap-2 items-center">
                    <input type="password" name="account_password" id="account_password" placeholder="Senha da conta (exigida)" class="flex-1 px-4 py-3 rounded-xl border border-gray-200" required />
                    <button type="button" id="send-wallet-otp" class="px-4 py-3 rounded-xl bg-gray-100">Enviar OTP</button>
                </div>
                <div class="flex gap-2 items-center">
                    <input type="text" name="otp" id="wallet_otp" placeholder="Código 2FA recebido por email" class="flex-1 px-4 py-3 rounded-xl border border-gray-200" required />
                </div>
                <div class="text-right">
                    <button type="submit" class="h-12 px-6 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors">Atualizar PIN</button>
                </div>
            </div>
        </form>

        <script>
        (function(){
            const sendOtpBtn = document.getElementById('send-wallet-otp');
            const sendOtpUrl = "{{ route('wallet.sendOtp') }}";
            const csrf = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : '{{ csrf_token() }}';
            sendOtpBtn.addEventListener('click', async function(e){
                e.preventDefault();
                sendOtpBtn.disabled = true;
                try {
                    const res = await fetch(sendOtpUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        credentials: 'same-origin',
                        body: JSON.stringify({})
                    });
                    if (res.ok) {
                        alert('Código enviado para o seu email.');
                    } else {
                        const data = await res.json();
                        alert(data.message || 'Erro ao enviar OTP');
                    }
                } catch(err) {
                    alert('Erro de rede ao enviar OTP.');
                } finally { sendOtpBtn.disabled = false; }
            });
        })();
        </script>
    </div>

    <!-- Transactions -->
    <div class="bg-white rounded-3xl border border-gray-100 p-6">
        <h3 class="font-bold text-lg text-gray-800 mb-6">Transações Recentes</h3>
        <div class="space-y-4">
            @forelse($transactions as $tx)
                @php
                    $isCredit = in_array($tx->type, [
                        'admin_deposit', 'admin_load', 'transfer_in', 'refund',
                        'donation_in', 'solidarity_help_in',
                    ], true);
                    $isDebit = in_array($tx->type, [
                        'transfer_out', 'donation_out', 'solidarity_help_out', 'block',
                    ], true);
                    $icon = $isCredit ? 'arrow-down-left' : ($isDebit ? 'arrow-up-right' : 'minus');
                    $amountSign = $isCredit ? '+' : ($isDebit ? '-' : '');
                    $amountColor = $isCredit ? 'text-green-600' : ($isDebit ? 'text-red-600' : 'text-gray-500');
                    $iconColor = $isCredit
                        ? 'bg-green-50 text-green-600'
                        : ($isDebit ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500');
                @endphp
                <div class="flex justify-between items-center p-3 hover:bg-gray-50 rounded-xl transition-colors">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $iconColor }}">
                            <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900">{{ $tx->description ?? 'Transacao' }}</div>
                            <div class="text-xs text-gray-500">{{ $tx->created_at?->format('d/m/Y H:i') }}</div>
                        </div>
                    </div>
                    <div class="font-bold {{ $amountColor }}">
                        {{ $amountSign }} AOA {{ number_format($tx->amount, 2, ',', '.') }}
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Sem transações registradas ainda.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

