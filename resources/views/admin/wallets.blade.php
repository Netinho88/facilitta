@extends('layouts.admin')

@section('title', 'Carteiras')
@section('page_title', 'Carteiras')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm dark:bg-slate-900 dark:border-slate-800">
        <form method="GET" action="{{ route('admin.wallets') }}" class="flex flex-col md:flex-row md:items-center gap-3">
            <input type="text" name="q" value="{{ $q }}" placeholder="Buscar por nome ou email..." class="w-full md:w-80 px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-gray-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand text-white text-sm font-semibold hover:bg-orange-600">
                Buscar
            </button>
        </form>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 overflow-hidden shadow-sm dark:bg-slate-900 dark:border-slate-800">
        <div class="p-5 border-b border-gray-100 dark:border-slate-800">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Depositos em Carteira</h2>
            <p class="text-sm text-gray-500 dark:text-slate-400">Atualize o saldo dos usuarios manualmente.</p>
        </div>
        <div class="overflow-x-auto hidden md:block">
            <table class="w-full text-sm table-fixed">
                <thead class="bg-gray-50 text-gray-500 dark:bg-slate-800 dark:text-slate-300">
                    <tr>
                        <th class="text-left px-5 py-3 font-semibold w-2/12">Usuario</th>
                        <th class="text-left px-5 py-3 font-semibold w-3/12">Email</th>
                        <th class="text-left px-5 py-3 font-semibold w-2/12">Saldo Disponivel</th>
                        <th class="text-left px-5 py-3 font-semibold w-2/12">Saldo Bloqueado</th>
                        <th class="text-left px-5 py-3 font-semibold w-2/12">PIN</th>
                        <th class="text-left px-5 py-3 font-semibold w-3/12">Deposito</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    @forelse ($users as $user)
                        @php
                            $wallet = $user->wallet;
                        @endphp
                        <tr>
                            <td class="px-5 py-4 font-semibold text-gray-900 dark:text-white truncate">{{ $user->name }}</td>
                            <td class="px-5 py-4 text-gray-500 dark:text-slate-400 truncate">{{ $user->email }}</td>
                            <td class="px-5 py-4 text-gray-700 dark:text-slate-200">AOA {{ number_format($wallet?->balance_available ?? 0, 2, ',', '.') }}</td>
                            <td class="px-5 py-4 text-gray-700 dark:text-slate-200">AOA {{ number_format($wallet?->balance_blocked ?? 0, 2, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                @if ($wallet?->pin_hash)
                                    <div class="flex flex-col gap-2">
                                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-green-700 bg-green-50 border border-green-100 px-3 py-1 rounded-full">
                                            PIN definido
                                        </span>
                                        <form method="POST" action="{{ route('admin.wallets.resetPin', $user) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200 text-brand hover:bg-orange-50">
                                                Resetar PIN
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600 bg-gray-100 border border-gray-200 px-3 py-1 rounded-full">
                                        Sem PIN
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('admin.wallets.deposit') }}" class="grid grid-cols-1 gap-2 admin-deposit-form">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $user->id }}">
                                    <input type="number" step="0.01" min="1" name="amount" placeholder="Valor" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" required>
                                    <input type="text" name="description" placeholder="Descricao" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <button type="submit" class="px-3 py-2 rounded-lg bg-brand text-white text-xs font-bold hover:bg-orange-600">
                                        Carregar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-6 text-center text-gray-500 dark:text-slate-400">
                                Nenhum usuario encontrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden p-4 space-y-3">
            @forelse ($users as $user)
                @php
                    $wallet = $user->wallet;
                @endphp
                <div class="rounded-xl border border-gray-100 p-4 bg-white">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $user->name }}</p>
                            <p class="text-xs text-gray-500">{{ $user->email }}</p>
                        </div>
                        @if ($wallet?->pin_hash)
                            <form method="POST" action="{{ route('admin.wallets.resetPin', $user) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200 text-brand hover:bg-orange-50">
                                    Resetar PIN
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="mt-3 text-xs text-gray-600 space-y-1">
                        <p>Saldo: AOA {{ number_format($wallet?->balance_available ?? 0, 2, ',', '.') }}</p>
                        <p>Bloqueado: AOA {{ number_format($wallet?->balance_blocked ?? 0, 2, ',', '.') }}</p>
                        <p>PIN: {{ $wallet?->pin_hash ? 'Definido' : 'Sem PIN' }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.wallets.deposit') }}" class="mt-3 flex items-center gap-2 admin-deposit-form">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                        <input type="number" step="0.01" min="1" name="amount" placeholder="Valor" class="w-24 px-3 py-2 rounded-lg border border-gray-200 text-xs" required>
                        <input type="text" name="description" placeholder="Descricao" class="flex-1 px-3 py-2 rounded-lg border border-gray-200 text-xs">
                        <button type="submit" class="px-3 py-2 rounded-lg bg-brand text-white text-xs font-bold">
                            Carregar
                        </button>
                    </form>
                </div>
            @empty
                <div class="text-center text-sm text-gray-500">Nenhum usuario encontrado.</div>
            @endforelse
        </div>
        <div class="p-5 border-t border-gray-100 dark:border-slate-800">
            {{ $users->links() }}
        </div>
    </section>
</div>

<!-- Admin security modal -->
<div id="admin-security-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
  <div class="absolute inset-0 bg-black/40"></div>
  <div class="bg-white rounded-lg shadow-lg z-50 w-full max-w-md mx-4">
    <div class="p-4 border-b">
      <h3 class="font-bold">Confirmação de Segurança</h3>
      <p class="text-sm text-gray-500">Insira a Chave do Administrador e o código 2FA para confirmar o carregamento.</p>
    </div>
    <div class="p-4 space-y-3">
      <div>
        <label class="text-xs font-semibold">Usuario</label>
        <div id="admsec-user" class="text-sm font-medium"></div>
      </div>
      <div>
        <label class="text-xs font-semibold">Valor</label>
        <div id="admsec-amount" class="text-sm font-medium"></div>
      </div>
      <div>
        <label class="block text-xs font-semibold">Motivo</label>
        <div id="admsec-reason" class="text-sm"></div>
      </div>
      <div>
        <label class="block text-xs font-semibold">Chave do Administrador</label>
        <input id="admsec-key" type="text" maxlength="10" class="w-full px-3 py-2 rounded border" placeholder="A7kP93LmX2" />
      </div>
      <div>
        <label class="block text-xs font-semibold">Código 2FA</label>
        <div class="flex gap-2">
          <input id="admsec-otp" type="text" class="flex-1 px-3 py-2 rounded border" placeholder="000000" />
          <button id="admsec-send-otp" class="px-3 py-2 rounded bg-gray-100">Enviar OTP</button>
        </div>
      </div>
      <div id="admsec-error" class="text-sm text-red-600 hidden"></div>
    </div>
    <div class="p-4 border-t flex justify-end gap-2">
      <button id="admsec-cancel" class="px-4 py-2 rounded border">Cancelar</button>
      <button id="admsec-confirm" class="px-4 py-2 rounded bg-brand text-white">Confirmar</button>
    </div>
  </div>
</div>

<script>
(function(){
  const adminSendOtpUrl = "{{ route('admin.security.sendOtp') }}";
  const adminLoadUrl = "{{ route('admin.security.loadWallet') }}";

  function createModal() { return document.getElementById('admin-security-modal'); }
  const modal = createModal();
  let current = {};

  function showError(msg){
    const el = document.getElementById('admsec-error');
    el.textContent = msg; el.classList.remove('hidden');
  }
  function clearError(){ const el=document.getElementById('admsec-error'); el.textContent=''; el.classList.add('hidden'); }

  function openModal({userId, userName, amount, reason, csrf}){
    current = { userId, csrf };
    document.getElementById('admsec-user').textContent = userName + ' (id: ' + userId + ')';
    document.getElementById('admsec-amount').textContent = amount;
    document.getElementById('admsec-reason').textContent = reason || '';
    document.getElementById('admsec-key').value = '';
    document.getElementById('admsec-otp').value = '';
    clearError();
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }
  function closeModal(){ modal.classList.add('hidden'); modal.classList.remove('flex'); }

  document.addEventListener('click', function(e){
    if (e.target && e.target.id === 'admsec-cancel') { e.preventDefault(); closeModal(); }
  });

  // Intercept deposit forms
  document.addEventListener('submit', function(e){
    const form = e.target;
    if (!form || !form.querySelector) return;
    // identify deposit forms by presence of input[name="user_id"] and input[name="amount"] and class admin-deposit-form
    if (form.classList && form.classList.contains('admin-deposit-form')) {
      e.preventDefault();
      const userId = form.querySelector('input[name="user_id"]').value;
      const amount = form.querySelector('input[name="amount"]').value;
      const description = (form.querySelector('input[name="description"]') || {}).value || '';
      const csrf = (form.querySelector('input[name="_token"]') || {}).value || '';
      const userName = form.closest('tr') ? (form.closest('tr').querySelector('td') ? form.closest('tr').querySelector('td').textContent.trim() : '') : '';
      openModal({userId, userName, amount, reason: description, csrf});
    }
  });

  // Send OTP
  document.getElementById('admsec-send-otp').addEventListener('click', async function(e){
    e.preventDefault(); clearError();
    try{
      const res = await fetch(adminSendOtpUrl, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': current.csrf},
        credentials: 'same-origin',
        body: JSON.stringify({})
      });
      if (res.ok) {
        alert('OTP enviado para o seu email cadastrado.');
      } else {
        const data = await res.json();
        showError(data.message || 'Erro ao enviar OTP');
      }
    } catch(err){ showError('Erro de rede ao enviar OTP'); }
  });

  // Confirm and call protected load-wallet
  document.getElementById('admsec-confirm').addEventListener('click', async function(e){
    e.preventDefault(); clearError();
    const adminKey = document.getElementById('admsec-key').value.trim();
    const otp = document.getElementById('admsec-otp').value.trim();
    if (!adminKey) { showError('Informe a sua senha de administrador'); return; }
    if (!otp) { showError('Informe o código 2FA'); return; }

    try{
      const payload = { user_id: current.userId, amount: document.getElementById('admsec-amount').textContent, reason: document.getElementById('admsec-reason').textContent, admin_key: adminKey, otp: otp };
      // include csrf
      payload._token = current.csrf;

      const res = await fetch(adminLoadUrl, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': current.csrf},
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });

      if (res.ok) {
        const data = await res.json();
        if (data.status === 'success') {
          closeModal();
          // reload page to reflect changes
          window.location.reload();
        } else {
          showError(data.message || 'Erro desconhecido');
        }
      } else {
        const data = await res.json();
        showError(data.message || 'Erro no servidor');
      }
    } catch(err){ showError('Erro de rede ao enviar requisição'); }
  });
})();
</script>

@endsection
