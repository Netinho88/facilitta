@extends('layouts.app')

@section('title', 'Seja um doador')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-5 sm:px-6">
    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-red-700 via-red-600 to-rose-500 p-6 text-white shadow-lg sm:p-10">
        <div class="grid gap-8 lg:grid-cols-[1.3fr_.7fr] lg:items-center">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-bold uppercase tracking-wider"><i data-lucide="droplet" class="h-4 w-4"></i>Facilita Vida · Sangue</span>
                <h1 class="mt-4 max-w-2xl text-4xl font-black tracking-tight sm:text-5xl">Seja um doador</h1>
                <p class="mt-4 max-w-2xl text-base leading-7 text-white/90">Uma doação pode ajudar alguém a continuar vivo. Regista o teu perfil e recebe avisos quando um hospital tiver uma necessidade compatível e próxima.</p>
                <a href="#perfil-doador" class="mt-6 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-black text-red-700 shadow-sm transition hover:bg-red-50">
                    {{ $user->is_donor ? 'Gerir meu perfil de doador' : 'Quero ser doador' }}<i data-lucide="arrow-down" class="h-4 w-4"></i>
                </a>
            </div>
            <div class="rounded-2xl border border-white/20 bg-white/10 p-5 backdrop-blur-sm">
                <p class="text-sm font-bold text-white/80">Quando surgir uma necessidade compatível</p>
                <div class="mt-4 space-y-2">
                    @foreach ([['droplet','Necessidade de sangue'],['bell','Recebes uma notificação'],['heart','Escolhes se queres ajudar'],['message-circle','Contactas o hospital em segurança']] as [$icon,$label])
                        <div class="flex items-center gap-3 rounded-xl bg-white/10 p-3"><i data-lucide="{{ $icon }}" class="h-5 w-5 shrink-0"></i><span class="text-sm font-semibold">{{ $label }}</span></div>
                        @if (!$loop->last)<div class="ml-5 h-3 border-l border-dashed border-white/50"></div>@endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-red-600">Como funciona?</p>
            <h2 class="mt-1 text-xl font-black text-slate-950">Tu decides em cada etapa</h2>
            <ol class="mt-4 space-y-3">
                @foreach (['Regista o teu grupo sanguíneo','Indica a tua disponibilidade para emergências','Define o raio e a localização usados internamente para encontrar necessidades próximas','Recebe uma notificação quando o matching identificar uma possibilidade','Escolhe se queres manifestar interesse','Contacta o hospital pela conversa segura do Facilita'] as $step)
                    <li class="flex gap-3 text-sm leading-6 text-slate-600"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-red-50 text-xs font-black text-red-700">{{ $loop->iteration }}</span><span>{{ $step }}</span></li>
                @endforeach
            </ol>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-red-600">O teu perfil</p>
            <h2 class="mt-1 text-xl font-black text-slate-950">Informação sob o teu controlo</h2>
            <div class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
                <p><strong class="text-slate-800">Grupo sanguíneo:</strong> usado para compatibilidade preliminar.</p>
                <p><strong class="text-slate-800">Disponibilidade e raio:</strong> ajudam a encontrar necessidades operacionais próximas.</p>
                <p><strong class="text-slate-800">Localização:</strong> usada internamente para calcular a distância; não é mostrada no perfil público.</p>
                <p><strong class="text-slate-800">Histórico:</strong> quando aplicável, fica associado à tua conta e não é público.</p>
                <p class="rounded-xl bg-slate-50 p-3 text-xs">O matching é uma recomendação logística. A decisão de doar continua a ser tua e deve seguir a avaliação dos profissionais de saúde.</p>
            </div>
        </article>
    </section>

    <section id="perfil-doador" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="mb-5">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-red-600">{{ $user->is_donor ? 'Perfil ativo' : 'Começa por aqui' }}</p>
            <h2 class="mt-1 text-2xl font-black text-slate-950">{{ $user->is_donor ? 'Gerir perfil de doador' : 'Configurar perfil de doador' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Os dados do perfil não são publicados automaticamente.</p>
        </div>
        @if (session('status'))<p class="mb-4 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('facilita-vida.become-donor.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Grupo sanguíneo
                <select name="blood_type" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
                    <option value="">Selecione...</option>
                    @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)<option value="{{ $type }}" {{ old('blood_type', $user->blood_type ?? $user->blood_group) === $type ? 'selected' : '' }}>{{ $type }}</option>@endforeach
                </select>
            </label>
            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Última doação
                <input type="date" name="ultima_doacao" value="{{ old('ultima_doacao', optional($user->ultima_doacao)->toDateString()) }}" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
            </label>
            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Raio de disponibilidade (km)
                <input type="number" min="1" max="500" name="raio_disponivel_km" value="{{ old('raio_disponivel_km', $user->raio_disponivel_km ?? 20) }}" required class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
            </label>
            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Província (ranking)
                <input type="text" name="provincia" value="{{ old('provincia', $user->provincia) }}" class="w-full rounded-xl border-slate-200 px-3 py-3 font-normal focus:border-red-500 focus:ring-red-500">
            </label>
            <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm md:col-span-2"><input type="checkbox" name="is_donor" value="1" {{ old('is_donor', $user->is_donor) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-500"><span><strong class="block text-slate-800">Ativar perfil de doador</strong><span class="text-slate-500">Permite que o Facilita te considere em necessidades compatíveis.</span></span></label>
            <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm md:col-span-2"><input type="checkbox" name="disponivel_emergencia" value="1" {{ old('disponivel_emergencia', $user->disponivel_emergencia ?? true) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-500"><span><strong class="block text-slate-800">Disponível para emergências</strong><span class="text-slate-500">Podes alterar esta opção sempre que precisares.</span></span></label>
            <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm md:col-span-2"><input type="checkbox" name="blood_visibility" value="1" {{ old('blood_visibility', $user->blood_visibility ?? true) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-500"><span><strong class="block text-slate-800">Autorizar visibilidade pública do grupo sanguíneo</strong><span class="text-slate-500">Opcional. O grupo não é exibido publicamente quando esta opção está desativada.</span></span></label>
            <div class="flex flex-col gap-3 pt-2 sm:flex-row md:col-span-2">
                <button class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-red-600 px-5 text-sm font-black text-white hover:bg-red-700"><i data-lucide="check" class="h-4 w-4"></i>{{ $user->is_donor ? 'Guardar alterações' : 'Ativar perfil de doador' }}</button>
                <a href="{{ route('facilita-vida.ranking') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-700 hover:bg-slate-50">Ver ranking provincial</a>
            </div>
        </form>
    </section>
</div>
@endsection
