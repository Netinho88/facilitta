@extends('layouts.app')

@section('title', 'Meu Perfil')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<div class="max-w-4xl mx-auto space-y-8" x-data="{ isEditing: false, accountType: '{{ old('type', $user->type ?? 'user') }}', password: '', passwordConfirmation: '', confirmDeleteCompanyOpen: false, locationBusy: false, locationStatus: '', locationCaptured: '{{ old('location_latitude', $user->latitude) }}' !== '' && '{{ old('location_longitude', $user->longitude) }}' !== '', showCreateCompanyForm: {{ old('company_name') || old('category') || old('business_phone') || old('business_email') || old('description') ? 'true' : 'false' }} }">
    <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
        <div class="h-24 bg-brand"></div>

        <div class="px-8 pb-8">
            <div class="relative -mt-12 mb-4 flex justify-between items-end">
                <div class="w-24 h-24 rounded-full border-4 border-white bg-gray-200 flex items-center justify-center overflow-hidden shadow-md dark:border-slate-900 dark:bg-slate-800">
                    <i data-lucide="user" class="w-12 h-12 text-gray-400 dark:text-slate-300"></i>
                </div>
                <button
                    type="button"
                    @click="isEditing = !isEditing"
                    class="px-5 py-2 bg-brand text-white rounded-xl font-bold text-sm hover:bg-orange-600 transition-colors"
                    x-text="isEditing ? 'Cancelar' : 'Editar Perfil'"
                ></button>
            </div>

            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $user->name }}</h1>
            <p class="text-gray-500 text-sm mt-1 dark:text-slate-400">{{ $user->email }}</p>
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    @if ($user->type === 'user')
        <section class="rounded-3xl border border-orange-100 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900/80">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-brand">Modo Necessidade</p>
                    <h2 class="mt-1 text-xl font-black text-gray-900 dark:text-white">{{ $user->needs_mode_enabled ? 'Modo necessidade ativo' : 'A mesma conta, também para pedir ajuda' }}</h2>
                    <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-slate-300">Ativa esta opção quando estiveres a precisar de ajuda. A tua conta continuará a ser a mesma.</p>
                </div>
                <form method="POST" action="{{ route('profile.needs-mode.update') }}" class="flex flex-wrap gap-2">
                    @csrf
                    <input type="hidden" name="needs_mode_enabled" value="{{ $user->needs_mode_enabled ? 0 : 1 }}">
                    <button class="rounded-xl px-5 py-3 text-sm font-black text-white {{ $user->needs_mode_enabled ? 'bg-slate-700 hover:bg-slate-800' : 'bg-brand hover:bg-orange-600' }}">
                        {{ $user->needs_mode_enabled ? 'Desativar modo necessidade' : 'Ativar modo necessidade' }}
                    </button>
                    @if ($user->needs_mode_enabled)
                        <a href="{{ route('needy.requests.create') }}" class="rounded-xl border border-orange-200 px-5 py-3 text-sm font-black text-brand hover:bg-orange-50">Preciso de ajuda</a>
                    @endif
                </form>
            </div>
        </section>
    @endif

    @if (!$user->hasCompanyProfile() && in_array($user->type, ['user', 'needy'], true))
        <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Registar Farmácia</h2>
                    <p class="text-sm text-gray-600 mt-1 dark:text-slate-300">
                        Associa uma farmácia ao teu perfil. Os dados institucionais e a licença serão analisados antes de qualquer publicação.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-lg bg-orange-50 text-brand text-xs font-bold border border-orange-200">Novo</span>
            </div>

            <div class="mb-5" x-show="!showCreateCompanyForm" x-cloak>
                <button
                    type="button"
                    @click="showCreateCompanyForm = true"
                    class="w-full md:w-auto px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors"
                >
                    Iniciar registo de farmácia
                </button>
            </div>

            <form method="POST" action="{{ route('profile.company.create') }}" enctype="multipart/form-data" class="space-y-5" x-show="showCreateCompanyForm" x-cloak>
                @csrf
                <div class="grid md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nome comercial</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">NIF</label>
                        <input type="text" name="nif" value="{{ old('nif', $user->nif) }}" required inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nome legal (opcional)</label>
                        <input type="text" name="legal_name" value="{{ old('legal_name') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Telefone institucional</label>
                        <input type="text" name="business_phone" required value="{{ old('business_phone', trim(($user->phone_country_code ?? '') . ' ' . ($user->phone_number ?? ''))) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email institucional</label>
                    <input type="email" name="business_email" required value="{{ old('business_email', $user->email) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" />
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm text-gray-700">Morada<input name="address" required value="{{ old('address') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Província<input name="province" required value="{{ old('province') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Município<input name="municipality" required value="{{ old('municipality') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Bairro<input name="bairro" value="{{ old('bairro') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Responsável pelo estabelecimento<input name="responsible_name" required value="{{ old('responsible_name', $user->name) }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Cargo/função<input name="responsible_role" value="{{ old('responsible_role') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Telefone do responsável<input name="responsible_phone" required value="{{ old('responsible_phone', trim(($user->phone_country_code ?? '') . ' ' . ($user->phone_number ?? ''))) }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Número/licença<input name="license_number" required value="{{ old('license_number') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700 md:col-span-2">Documento de licenciamento (PDF/JPG/PNG, até 5 MB)<input type="file" name="pharmacy_license" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full rounded-lg border border-gray-300 p-2"></label>
                    <label class="text-sm text-gray-700">Abre às<input type="time" name="opening_time" value="{{ old('opening_time') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                    <label class="text-sm text-gray-700">Fecha às<input type="time" name="closing_time" value="{{ old('closing_time') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></label>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Descricao (Opcional)</label>
                    <textarea name="description" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100">{{ old('description') }}</textarea>
                </div>
                <div>
                    <button type="submit" class="w-full md:w-auto px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors">
                        Enviar registo para verificação
                    </button>
                </div>
            </form>
        </div>
    @elseif ($user->hasCompanyProfile())
        <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Modo Empresa</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $user->company->company_name ?? ($user->company_name ?? 'Empresa ativa') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('my-company.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors">
                        Gerir Minha Empresa
                    </a>
                    @if (in_array($user->type, ['user', 'needy'], true))
                        <form method="POST" action="{{ route('profile.company.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="button" @click="confirmDeleteCompanyOpen = true" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-red-200 bg-red-50 text-red-700 font-bold hover:bg-red-100 transition-colors">
                                Eliminar minha empresa
                            </button>

                            <div
                                x-show="confirmDeleteCompanyOpen"
                                x-transition.opacity
                                x-cloak
                                class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4"
                            >
                                <div class="absolute inset-0 bg-black/60" @click="confirmDeleteCompanyOpen = false"></div>

                                <div class="relative w-full sm:max-w-md bg-white dark:bg-slate-900 border border-red-100 dark:border-slate-700 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl">
                                    <div class="mx-auto mb-4 w-12 h-12 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center">
                                        <i data-lucide="triangle-alert" class="w-6 h-6"></i>
                                    </div>
                                    <h3 class="text-lg font-extrabold text-gray-900 dark:text-white text-center">Eliminar Empresa</h3>
                                    <p class="mt-2 text-sm text-gray-600 dark:text-slate-300 text-center">
                                        Esta acao vai remover sua empresa e dados comerciais vinculados, incluindo produtos e operacoes relacionadas.
                                    </p>

                                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="confirmDeleteCompanyOpen = false"
                                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-gray-700 font-semibold hover:bg-gray-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800"
                                        >
                                            Cancelar
                                        </button>
                                        <button
                                            type="submit"
                                            class="w-full px-4 py-2.5 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700"
                                        >
                                            Sim, eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70 dark:shadow-[0_20px_50px_-25px_rgba(0,0,0,0.8)]">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="location_accuracy" id="profile_location_accuracy" value="{{ old('location_accuracy', $user->location_accuracy) }}">

            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nome Completo</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" required />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Telefone</label>
                    <div class="mt-1 flex gap-3">
                        <select name="phone_country_code" :disabled="!isEditing" class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100">
                            <option value="+244" {{ old('phone_country_code', $user->phone_country_code ?? '+244') === '+244' ? 'selected' : '' }}>Angola +244</option>
                            <option value="+258" {{ old('phone_country_code', $user->phone_country_code) === '+258' ? 'selected' : '' }}>Mocambique +258</option>
                            <option value="+351" {{ old('phone_country_code', $user->phone_country_code) === '+351' ? 'selected' : '' }}>Portugal +351</option>
                            <option value="+55" {{ old('phone_country_code', $user->phone_country_code) === '+55' ? 'selected' : '' }}>Brasil +55</option>
                            <option value="+27" {{ old('phone_country_code', $user->phone_country_code) === '+27' ? 'selected' : '' }}>Africa do Sul +27</option>
                            <option value="+1" {{ old('phone_country_code', $user->phone_country_code) === '+1' ? 'selected' : '' }}>EUA +1</option>
                        </select>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" :disabled="!isEditing" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" placeholder="Ex: 924778157" />
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Localizacao</label>
                    <div class="mt-2 rounded-xl border border-orange-200 bg-orange-50 p-4">
                        <p class="text-xs text-orange-800">
                            Configure sua localizacao agora ou depois. Isso melhora resultados de empresas, farmacias e doacoes proximas.
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                :disabled="!isEditing || locationBusy"
                                @click="
                                    if (!navigator.geolocation) { locationStatus = 'Geolocalizacao nao suportada neste dispositivo.'; return; }
                                    locationBusy = true;
                                    locationStatus = '';
                                    navigator.geolocation.getCurrentPosition(
                                        (position) => {
                                            document.getElementById('profile_location_latitude').value = String(position.coords.latitude);
                                            document.getElementById('profile_location_longitude').value = String(position.coords.longitude);
                                            document.getElementById('profile_location_accuracy').value = String(position.coords.accuracy || '');
                                            if (window.openProfileMapPicker) {
                                                window.openProfileMapPicker(position.coords.latitude, position.coords.longitude);
                                            }
                                            locationCaptured = true;
                                            locationBusy = false;
                                            locationStatus = 'Localizacao capturada com sucesso.';
                                        },
                                        () => {
                                            locationBusy = false;
                                            locationStatus = 'Nao foi possivel capturar a localizacao. Verifique a permissao do navegador.';
                                        },
                                        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                                    );
                                "
                                class="px-4 py-2 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                                <span x-text="locationBusy ? 'Capturando...' : 'Usar localizacao atual'"></span>
                            </button>
                            <span x-show="locationCaptured" x-cloak class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">
                                Localizacao pronta para salvar
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-1 md:grid-cols-[1fr_auto] gap-2">
                            <input
                                type="text"
                                id="profile_map_search"
                                :disabled="!isEditing"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700 disabled:opacity-60"
                                placeholder="Buscar local no mapa (bairro, rua, cidade)"
                            >
                            <button
                                type="button"
                                :disabled="!isEditing"
                                onclick="searchProfileMapLocation()"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors disabled:opacity-60"
                            >
                                Buscar no mapa
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button
                                type="button"
                                :disabled="!isEditing"
                                onclick="openProfileMapPicker()"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors disabled:opacity-60"
                            >
                                Marcar no mapa
                            </button>
                        </div>
                        <div id="profile_map_wrap" class="hidden mt-3">
                            <div id="profile_map" class="w-full h-64 rounded-xl border border-gray-200"></div>
                            <p class="mt-2 text-xs text-gray-500">Clique no mapa para marcar a localizacao exata.</p>
                        </div>
                        <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs text-gray-600 mb-1">Latitude</label>
                                <input
                                    type="number"
                                    step="0.0000001"
                                    min="-90"
                                    max="90"
                                    name="location_latitude"
                                    id="profile_location_latitude"
                                    value="{{ old('location_latitude', $user->latitude) }}"
                                    :disabled="!isEditing"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700 disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100"
                                >
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600 mb-1">Longitude</label>
                                <input
                                    type="number"
                                    step="0.0000001"
                                    min="-180"
                                    max="180"
                                    name="location_longitude"
                                    id="profile_location_longitude"
                                    value="{{ old('location_longitude', $user->longitude) }}"
                                    :disabled="!isEditing"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700 disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100"
                                >
                            </div>
                        </div>
                        <p x-show="locationStatus" x-text="locationStatus" class="mt-2 text-xs text-gray-700"></p>
                        @if ($user->location_updated_at)
                            <p class="mt-2 text-xs text-gray-500">
                                Ultima atualizacao: {{ $user->location_updated_at->format('d/m/Y H:i') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Tipo de Conta</label>
                <select name="type" x-model="accountType" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" required>
                    <option value="user">Usuario</option>
                    @if ($user->type === 'company' || $user->hasCompanyProfile())
                        <option value="company">Empresa</option>
                    @endif
                    <option value="needy">Necessitado</option>
                    <option value="hospital">Hospital</option>
                </select>
            </div>

            <div x-show="accountType === 'user' || accountType === 'needy'" x-cloak>
                <label class="block text-sm font-medium text-gray-700">
                    Grupo Sanguineo <span x-show="accountType === 'needy'" class="text-red-600">*</span>
                </label>
                <select name="blood_group" :required="accountType === 'needy'" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100">
                    <option value="">Selecione...</option>
                    <option value="A+" {{ old('blood_group', $user->blood_group) === 'A+' ? 'selected' : '' }}>A+</option>
                    <option value="A-" {{ old('blood_group', $user->blood_group) === 'A-' ? 'selected' : '' }}>A-</option>
                    <option value="O+" {{ old('blood_group', $user->blood_group) === 'O+' ? 'selected' : '' }}>O+</option>
                    <option value="O-" {{ old('blood_group', $user->blood_group) === 'O-' ? 'selected' : '' }}>O-</option>
                    <option value="B+" {{ old('blood_group', $user->blood_group) === 'B+' ? 'selected' : '' }}>B+</option>
                    <option value="B-" {{ old('blood_group', $user->blood_group) === 'B-' ? 'selected' : '' }}>B-</option>
                    <option value="AB+" {{ old('blood_group', $user->blood_group) === 'AB+' ? 'selected' : '' }}>AB+</option>
                    <option value="AB-" {{ old('blood_group', $user->blood_group) === 'AB-' ? 'selected' : '' }}>AB-</option>
                </select>
                <label class="mt-3 flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="blood_visibility" value="1" :disabled="!isEditing" {{ old('blood_visibility', $user->blood_visibility) ? 'checked' : '' }}>
                    Permitir visualizacao do meu grupo sanguineo por hospitais aprovados.
                </label>
            </div>

            <div x-show="accountType === 'company'" x-cloak class="space-y-4 p-4 rounded-lg bg-gray-50 border border-gray-200 dark:bg-slate-900/70 dark:border-slate-700/70">
                <h3 class="font-semibold text-gray-800 dark:text-slate-200">Dados da Empresa</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nome da Empresa</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">NIF (Opcional)</label>
                    <input type="text" name="nif" value="{{ old('nif', $user->nif) }}" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Categoria</label>
                    <select name="category" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100">
                        <option value="Farmacia" {{ old('category', $user->category) === 'Farmacia' ? 'selected' : '' }}>Farmacia</option>
                        <option value="Supermercado" {{ old('category', $user->category) === 'Supermercado' ? 'selected' : '' }}>Supermercado</option>
                        <option value="Clinica" {{ old('category', $user->category) === 'Clinica' ? 'selected' : '' }}>Clinica</option>
                        <option value="Hospital" {{ old('category', $user->category) === 'Hospital' ? 'selected' : '' }}>Hospital</option>
                        <option value="Laboratorio" {{ old('category', $user->category) === 'Laboratorio' ? 'selected' : '' }}>Laboratorio</option>
                        <option value="Restaurante" {{ old('category', $user->category) === 'Restaurante' ? 'selected' : '' }}>Restaurante</option>
                        <option value="Padaria" {{ old('category', $user->category) === 'Padaria' ? 'selected' : '' }}>Padaria</option>
                        <option value="Loja de Roupas" {{ old('category', $user->category) === 'Loja de Roupas' ? 'selected' : '' }}>Loja de Roupas</option>
                        <option value="Loja de Eletronicos" {{ old('category', $user->category) === 'Loja de Eletronicos' ? 'selected' : '' }}>Loja de Eletronicos</option>
                        <option value="Papelaria" {{ old('category', $user->category) === 'Papelaria' ? 'selected' : '' }}>Papelaria</option>
                        <option value="Oficina Mecanica" {{ old('category', $user->category) === 'Oficina Mecanica' ? 'selected' : '' }}>Oficina Mecanica</option>
                        <option value="Transportes" {{ old('category', $user->category) === 'Transportes' ? 'selected' : '' }}>Transportes</option>
                        <option value="Hotel" {{ old('category', $user->category) === 'Hotel' ? 'selected' : '' }}>Hotel</option>
                        <option value="Escola" {{ old('category', $user->category) === 'Escola' ? 'selected' : '' }}>Escola</option>
                        <option value="Universidade" {{ old('category', $user->category) === 'Universidade' ? 'selected' : '' }}>Universidade</option>
                        <option value="Academia" {{ old('category', $user->category) === 'Academia' ? 'selected' : '' }}>Academia</option>
                        <option value="Salao de Beleza" {{ old('category', $user->category) === 'Salao de Beleza' ? 'selected' : '' }}>Salao de Beleza</option>
                        <option value="Barbearia" {{ old('category', $user->category) === 'Barbearia' ? 'selected' : '' }}>Barbearia</option>
                        <option value="Tecnologia e Software" {{ old('category', $user->category) === 'Tecnologia e Software' ? 'selected' : '' }}>Tecnologia e Software</option>
                        <option value="Construcao Civil" {{ old('category', $user->category) === 'Construcao Civil' ? 'selected' : '' }}>Construcao Civil</option>
                        <option value="Imobiliaria" {{ old('category', $user->category) === 'Imobiliaria' ? 'selected' : '' }}>Imobiliaria</option>
                        <option value="Outro" {{ old('category', $user->category) === 'Outro' ? 'selected' : '' }}>Outro</option>
                    </select>
                </div>
            </div>

            <div x-show="accountType === 'needy'" x-cloak class="space-y-4 p-4 rounded-lg bg-orange-50 border border-orange-100 dark:bg-slate-900/70 dark:border-slate-700/70">
                <h3 class="font-semibold text-gray-800 dark:text-slate-200">Dados do Pedido de Ajuda</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Descreva sua situacao</label>
                    <textarea name="description" rows="4" :disabled="!isEditing" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand disabled:opacity-60 dark:bg-slate-900/70 dark:border-slate-700 dark:text-slate-100">{{ old('description', $user->description) }}</textarea>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" :disabled="!isEditing" class="w-full md:w-auto px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                    Salvar Alteracoes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function () {
        let profileMap = null;
        let profileMarker = null;

        const latInput = () => document.getElementById('profile_location_latitude');
        const lngInput = () => document.getElementById('profile_location_longitude');
        const accInput = () => document.getElementById('profile_location_accuracy');
        const mapWrap = () => document.getElementById('profile_map_wrap');
        const mapEl = () => document.getElementById('profile_map');

        function setProfileCoords(lat, lng, accuracy = '') {
            if (latInput()) latInput().value = String(lat);
            if (lngInput()) lngInput().value = String(lng);
            if (accInput()) accInput().value = String(accuracy || '');
        }

        window.openProfileMapPicker = function (initialLat = null, initialLng = null) {
            if (typeof L === 'undefined' || !mapWrap() || !mapEl()) return;
            mapWrap().classList.remove('hidden');

            const currentLat = parseFloat((latInput()?.value || '').trim());
            const currentLng = parseFloat((lngInput()?.value || '').trim());
            const startLat = Number.isFinite(initialLat) ? initialLat : (Number.isFinite(currentLat) ? currentLat : -8.8383);
            const startLng = Number.isFinite(initialLng) ? initialLng : (Number.isFinite(currentLng) ? currentLng : 13.2344);

            if (!profileMap) {
                profileMap = L.map('profile_map').setView([startLat, startLng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(profileMap);

                profileMap.on('click', (event) => {
                    const { lat, lng } = event.latlng;
                    if (!profileMarker) {
                        profileMarker = L.marker([lat, lng], { draggable: true }).addTo(profileMap);
                        profileMarker.on('dragend', (dragEvent) => {
                            const pos = dragEvent.target.getLatLng();
                            setProfileCoords(pos.lat, pos.lng, '');
                        });
                    } else {
                        profileMarker.setLatLng([lat, lng]);
                    }
                    setProfileCoords(lat, lng, '');
                });
            } else {
                profileMap.setView([startLat, startLng], 13);
                setTimeout(() => profileMap.invalidateSize(), 200);
            }

            if (!profileMarker && Number.isFinite(currentLat) && Number.isFinite(currentLng)) {
                profileMarker = L.marker([currentLat, currentLng], { draggable: true }).addTo(profileMap);
                profileMarker.on('dragend', (dragEvent) => {
                    const pos = dragEvent.target.getLatLng();
                    setProfileCoords(pos.lat, pos.lng, '');
                });
            } else if (profileMarker && Number.isFinite(startLat) && Number.isFinite(startLng)) {
                profileMarker.setLatLng([startLat, startLng]);
            }
        };

        window.searchProfileMapLocation = async function () {
            const input = document.getElementById('profile_map_search');
            const query = (input?.value || '').trim();
            if (!query) return;

            window.openProfileMapPicker();

            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Falha');
                const data = await res.json();
                if (!Array.isArray(data) || !data.length) return;
                const lat = parseFloat(data[0].lat);
                const lng = parseFloat(data[0].lon);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

                profileMap.setView([lat, lng], 15);
                if (!profileMarker) {
                    profileMarker = L.marker([lat, lng], { draggable: true }).addTo(profileMap);
                    profileMarker.on('dragend', (dragEvent) => {
                        const pos = dragEvent.target.getLatLng();
                        setProfileCoords(pos.lat, pos.lng, '');
                    });
                } else {
                    profileMarker.setLatLng([lat, lng]);
                }
                setProfileCoords(lat, lng, '');
            } catch (e) {
                // silent
            }
        };
    })();
</script>
@endpush
