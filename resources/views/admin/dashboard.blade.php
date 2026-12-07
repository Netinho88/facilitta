@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Admin')

@section('content')
<div class="space-y-6">
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand to-orange-500 text-white p-6 md:p-8 shadow-2xl shadow-orange-500/20 border border-orange-200/30">
        <div class="absolute -top-16 -right-16 h-48 w-48 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-black/10 blur-3xl"></div>
        <div class="relative flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.25em] text-white/80">Painel Executivo</p>
                <h2 class="text-3xl md:text-4xl font-black mt-2">Visao Geral do Ecossistema</h2>
                <p class="text-sm text-white/80 mt-2">Dados consolidados das novas funcionalidades da plataforma.</p>
            </div>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="rounded-xl bg-white/15 px-3 py-2">
                    <p class="text-white/70">Seguimentos</p>
                    <p class="text-lg font-black">{{ number_format($totalFollowLinks) }}</p>
                </div>
                <div class="rounded-xl bg-white/15 px-3 py-2">
                    <p class="text-white/70">Google Sign-in</p>
                    <p class="text-lg font-black">{{ number_format($googleUsers) }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <p class="text-xs text-gray-500">Usuarios totais</p>
            <p class="text-3xl font-black text-gray-900 mt-1">{{ number_format($totalUsers) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <p class="text-xs text-gray-500">Empresas ativas no sistema</p>
            <p class="text-3xl font-black text-blue-600 mt-1">{{ number_format($totalCompanies) }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ number_format($verifiedCompanies) }} verificadas</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <p class="text-xs text-gray-500">Necessitados cadastrados</p>
            <p class="text-3xl font-black text-rose-600 mt-1">{{ number_format($totalNeedy) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <p class="text-xs text-gray-500">Contas hibridas (user/needy + empresa)</p>
            <p class="text-3xl font-black text-emerald-600 mt-1">{{ number_format($hybridAccounts) }}</p>
        </div>
    </div>

    @if (auth()->user()->canManageAdmins())
        <section class="rounded-2xl border border-gray-100 bg-white p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div><p class="text-xs uppercase tracking-wide text-gray-500">Carteira Facilita</p><h2 class="mt-1 text-lg font-black text-gray-900">Doações diretas recentes</h2></div>
                <a href="{{ route('admin.direct-donations') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-bold text-white">Abrir histórico</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($recentDirectDonations as $donation)
                    <a href="{{ route('admin.direct-donations.show', $donation) }}" class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                        <span>{{ $donation->donor->name ?? 'Conta removida' }} → {{ $donation->recipient->name ?? 'Conta removida' }}</span>
                        <span class="font-semibold">{{ $donation->status === 'completed' ? number_format((float) $donation->amount, 2, ',', '.') . ' Kz · concluída' : 'Falhada · '.$donation->failure_code }}</span>
                    </a>
                @empty
                    <p class="py-3 text-sm text-gray-500">Ainda não há doações diretas registadas.</p>
                @endforelse
            </div>
        </section>
    @endif

    <div class="grid xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-bold text-gray-900">Ultimos cadastros</h2>
                <span class="text-xs px-2 py-1 rounded-lg bg-orange-50 border border-orange-100 text-brand">8 mais recentes</span>
            </div>
            <div class="overflow-x-auto hidden md:block">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="text-left px-5 py-3 font-semibold">Nome</th>
                            <th class="text-left px-5 py-3 font-semibold">Email</th>
                            <th class="text-left px-5 py-3 font-semibold">Tipo</th>
                            <th class="text-left px-5 py-3 font-semibold">Google</th>
                            <th class="text-left px-5 py-3 font-semibold">Seguidores</th>
                            <th class="text-left px-5 py-3 font-semibold">Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentUsers as $user)
                            <tr class="border-t border-gray-100">
                                <td class="px-5 py-3 text-gray-800">{{ $user->name }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ $user->email }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-1 rounded-lg text-xs font-bold bg-orange-50 text-brand border border-orange-100">
                                        {{ strtoupper($user->type ?? 'USER') }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-gray-700">{{ $user->google_id ? 'Sim' : 'Nao' }}</td>
                                <td class="px-5 py-3 text-gray-700">{{ number_format($user->followers_count ?? 0) }}</td>
                                <td class="px-5 py-3 text-gray-500">{{ optional($user->created_at)->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-6 text-center text-gray-400">Sem registros ainda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="md:hidden p-4 space-y-3">
                @forelse ($recentUsers as $user)
                    <div class="rounded-xl border border-gray-100 p-4 bg-white">
                        <p class="font-semibold text-gray-900">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $user->email }}</p>
                        <div class="mt-2 text-xs text-gray-600 flex flex-wrap gap-2">
                            <span class="px-2 py-1 rounded-lg bg-orange-50 text-brand border border-orange-100">{{ strtoupper($user->type ?? 'USER') }}</span>
                            <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Google: {{ $user->google_id ? 'Sim' : 'Nao' }}</span>
                            <span class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-100">Seg: {{ number_format($user->followers_count ?? 0) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-sm text-gray-500">Sem registros ainda.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100">
                <h2 class="font-bold text-gray-900">Perfis mais seguidos</h2>
            </div>
            <div class="p-4 space-y-3">
                @forelse ($topFollowedUsers as $rank => $user)
                    <div class="rounded-xl border border-gray-100 p-3 bg-gray-50">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $user->name }}</p>
                                <p class="text-xs text-gray-500">{{ $user->email }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500">#{{ $rank + 1 }}</p>
                                <p class="text-sm font-black text-brand">{{ number_format($user->followers_count ?? 0) }} seg</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Sem dados de seguidores ainda.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
