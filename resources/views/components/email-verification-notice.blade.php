@if (auth()->check() && !auth()->user()->hasVerifiedEmail())
    <div role="status" class="mb-4 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
        <p>A tua conta está ativa. Confirma o email antes de carregar saldo na carteira; podes continuar a usar as restantes áreas.</p>
        <a href="{{ route('verification.notice') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-amber-800 px-4 py-2 font-semibold text-white hover:bg-amber-900">Confirmar email</a>
    </div>
@endif