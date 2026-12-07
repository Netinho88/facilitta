@extends('layouts.app')

@section('title', 'Estado do cadastro da farmácia')

@section('content')
<div class="mx-auto max-w-3xl space-y-5 px-4 py-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-bold uppercase tracking-widest text-brand">Cadastro de farmácia</p>
        <h1 class="mt-2 text-2xl font-black text-slate-900">{{ $pharmacy->company->company_name }}</h1>
        @php($labels = ['pending' => 'Pendente de análise', 'rejected' => 'Cadastro rejeitado', 'suspended' => 'Cadastro suspenso'])
        <p class="mt-4 inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-sm font-bold text-amber-800">{{ $labels[$pharmacy->status] ?? 'A aguardar aprovação' }}</p>
        @if ($pharmacy->verification_reason)
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="font-bold">Nota da equipa administrativa</p><p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $pharmacy->verification_reason }}</p></div>
        @else
            <p class="mt-5 text-sm text-slate-600">A gestão operacional da farmácia, incluindo catálogo, lotes e stock, ficará disponível depois da aprovação administrativa.</p>
        @endif
        <p class="mt-5 text-xs text-slate-500">Submetida em {{ optional($pharmacy->created_at)->format('d/m/Y H:i') }}.</p>
    </section>
</div>
@endsection
