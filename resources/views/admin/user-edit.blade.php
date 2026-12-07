@extends('layouts.admin')

@section('title', 'Editar Usuario')
@section('page_title', 'Editar Usuario')

@section('content')
<div class="max-w-4xl">
    @if (session('status'))
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="bg-white rounded-2xl border border-gray-100 p-6 space-y-6" x-data="{ accountType: '{{ old('type', $user->type ?? 'user') }}', isAdmin: {{ old('is_admin', $user->is_admin) ? 'true' : 'false' }} }">
        @csrf
        @method('PUT')
        <input type="hidden" name="account_type" :value="accountType === 'company' ? 'company' : (accountType === 'hospital' ? 'hospital' : 'user')">

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nome</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" required>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">Telefone</label>
                <div class="mt-1 flex gap-3">
                    <select name="phone_country_code" class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                        <option value="+244" {{ old('phone_country_code', $user->phone_country_code ?? '+244') === '+244' ? 'selected' : '' }}>Angola +244</option>
                        <option value="+258" {{ old('phone_country_code', $user->phone_country_code) === '+258' ? 'selected' : '' }}>Mocambique +258</option>
                        <option value="+351" {{ old('phone_country_code', $user->phone_country_code) === '+351' ? 'selected' : '' }}>Portugal +351</option>
                        <option value="+55" {{ old('phone_country_code', $user->phone_country_code) === '+55' ? 'selected' : '' }}>Brasil +55</option>
                        <option value="+27" {{ old('phone_country_code', $user->phone_country_code) === '+27' ? 'selected' : '' }}>Africa do Sul +27</option>
                        <option value="+1" {{ old('phone_country_code', $user->phone_country_code) === '+1' ? 'selected' : '' }}>EUA +1</option>
                    </select>
                    <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" placeholder="Ex: 924778157">
                </div>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Tipo</label>
                <select name="type" x-model="accountType" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" required>
                    <option value="user">Usuario</option>
                    <option value="company">Empresa</option>
                    <option value="needy">Necessitado</option>
                    <option value="hospital">Hospital</option>
                </select>
            </div>
            @if (auth()->user()->canManageAdmins())
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_admin" value="1" x-model="isAdmin" {{ old('is_admin', $user->is_admin) ? 'checked' : '' }} class="rounded border-gray-300 text-brand focus:ring-brand">
                        Tornar administrador
                    </label>
                </div>
            @endif
        </div>

        @if (auth()->user()->canManageAdmins())
            <div x-show="isAdmin" x-cloak>
                <label class="block text-sm font-medium text-gray-700">Nivel de permissao do admin</label>
                <select name="admin_level" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                    <option value="limited" {{ old('admin_level', $user->admin_level) === 'limited' ? 'selected' : '' }}>Admin com limitacoes</option>
                    <option value="full" {{ old('admin_level', $user->admin_level) === 'full' ? 'selected' : '' }}>Admin sem limitacoes</option>
                </select>
                <p class="text-xs text-gray-500 mt-2">Somente o admin geral pode definir este nivel.</p>
            </div>
        @endif

        <div x-show="accountType === 'user' || accountType === 'needy'" x-cloak>
            <label class="block text-sm font-medium text-gray-700">Grupo sanguineo</label>
            <select name="blood_group" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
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
            <label class="mt-3 inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="blood_visibility" value="1" {{ old('blood_visibility', $user->blood_visibility) ? 'checked' : '' }}>
                Permitir visualizacao por hospitais aprovados.
            </label>
        </div>

        <div x-show="accountType === 'company'" x-cloak class="space-y-4 p-4 rounded-lg bg-gray-50 border border-gray-200">
            <h3 class="font-semibold text-gray-800">Dados da Empresa</h3>
            <div>
                <label class="block text-sm font-medium text-gray-700">Nome da Empresa</label>
                <input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">NIF (Opcional)</label>
                <input type="text" name="nif" value="{{ old('nif', $user->nif) }}" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Categoria</label>
                <select name="category" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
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

        <div x-show="accountType === 'needy'" x-cloak>
            <label class="block text-sm font-medium text-gray-700">Descricao</label>
            <textarea name="description" rows="4" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">{{ old('description', $user->description) }}</textarea>
        </div>

        <div class="pt-2 border-t border-gray-100">
            <h3 class="font-semibold text-gray-900">Redefinir senha (opcional)</h3>
            <div class="grid md:grid-cols-2 gap-5 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nova senha</label>
                    <input type="password" name="password" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Confirmar nova senha</label>
                    <input type="password" name="password_confirmation" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors">
                Salvar alteracoes
            </button>
            <a href="{{ route('admin.users') }}" class="px-6 py-3 rounded-xl border border-gray-200 text-gray-700 font-semibold hover:bg-gray-50">
                Voltar
            </a>
        </div>
    </form>
</div>
@endsection
