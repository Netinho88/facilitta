@extends('layouts.admin')

@section('page_title', 'Verificação de Farmácias')

@section('content')
<div class="space-y-5">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-xl font-black text-slate-900 dark:text-white">Pedidos de farmácia</h2><p class="mt-1 text-sm text-slate-500">Os documentos são apresentados apenas através desta área administrativa protegida.</p></div>
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                <option value="">Todos os estados</option>
                @foreach (['pending' => 'Pendente', 'approved' => 'Aprovada', 'rejected' => 'Rejeitada', 'suspended' => 'Suspensa'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-bold text-white">Filtrar</button>
        </form>
    </div>

    @forelse ($pharmacies as $pharmacy)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ $pharmacy->company->company_name ?? 'Empresa sem perfil' }}</h3>
                    @if ($pharmacy->legal_name)<p class="text-sm text-slate-600 dark:text-slate-300">Nome legal: {{ $pharmacy->legal_name }}</p>@endif
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">NIF {{ $pharmacy->company->nif }} · {{ $pharmacy->company->municipality }}, {{ $pharmacy->company->province }}{{ $pharmacy->neighborhood ? ' · '.$pharmacy->neighborhood : '' }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Responsável: {{ $pharmacy->responsible_name }}{{ $pharmacy->responsible_role ? ' · '.$pharmacy->responsible_role : '' }} · {{ $pharmacy->responsible_phone }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $pharmacy->company->business_email }} · {{ $pharmacy->company->business_phone }}</p>
                    <p class="mt-1 text-xs text-slate-500">Conta: {{ $pharmacy->company->owner->name ?? '—' }} ({{ $pharmacy->company->owner->email ?? '—' }}) · Licença: {{ $pharmacy->license_number }}</p>
                </div>
                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <span class="rounded-full border px-3 py-1 text-xs font-bold">{{ ucfirst($pharmacy->status) }}</span>
                    @if ($pharmacy->license_document_path)
                        <a href="{{ route('admin.pharmacies.document', $pharmacy) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Abrir documento de licença</a>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('admin.pharmacies.decision', $pharmacy) }}" class="mt-5 grid gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 md:grid-cols-[180px_1fr_auto]">
                @csrf
                <select name="decision" required class="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    <option value="">Registar decisão</option>
                    <option value="approved">Aprovar</option>
                    <option value="rejected">Rejeitar</option>
                    <option value="suspended">Suspender</option>
                </select>
                <input name="reason" required minlength="5" maxlength="2000" value="{{ old('reason') }}" placeholder="Motivo/nota da decisão (obrigatório)" class="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-bold text-white hover:bg-orange-600">Guardar decisão</button>
                @if ($errors->any())<p class="text-sm text-red-700 md:col-span-3">{{ $errors->first() }}</p>@endif
            </form>

            @if ($pharmacy->verification_reason)
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Decisão atual: {{ $pharmacy->verification_reason }} @if($pharmacy->verified_at) · {{ $pharmacy->verified_at->format('d/m/Y H:i') }} @endif</p>
            @endif
            @if ($pharmacy->verificationEvents->isNotEmpty())
                <details class="mt-3 text-sm"><summary class="cursor-pointer font-semibold text-slate-600 dark:text-slate-300">Histórico de decisões ({{ $pharmacy->verificationEvents->count() }})</summary>
                    <ul class="mt-2 space-y-2">@foreach ($pharmacy->verificationEvents as $event)<li class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800"><strong>{{ ucfirst($event->decision) }}</strong> · {{ $event->admin->name ?? 'Administrador' }} · {{ $event->created_at->format('d/m/Y H:i') }}<br>{{ $event->reason }}</li>@endforeach</ul>
                </details>
            @endif
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500 dark:border-slate-700">Não há registos de farmácia neste filtro.</div>
    @endforelse
    <div>{{ $pharmacies->links() }}</div>
</div>
@endsection
