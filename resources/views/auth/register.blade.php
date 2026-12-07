<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Facilita - Criar Conta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/lucide@latest"></script>
    <style>[x-cloak] { display: none !important; }</style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#FF6B00', 50: '#fff7ed', 600: '#ea580c' }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 flex flex-col justify-center min-h-screen py-12 sm:px-6 lg:px-8">

    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <a href="/" class="flex justify-center mb-6">
            <span class="text-3xl font-bold text-brand">FACILITA</span>
        </a>
        <h2 class="text-center text-3xl font-extrabold text-gray-900">
            Crie sua conta
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Escolha o tipo de perfil que melhor se adapta a voce
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-3xl" x-data="{ accountType: '{{ old('type', 'user') }}' }">
        <div class="bg-white py-8 px-4 shadow-xl shadow-orange-900/5 sm:rounded-2xl sm:px-10 border border-gray-100">
            @if ($errors->any())
                <div id="registration-errors" role="alert" aria-live="assertive" tabindex="-1" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                    <p class="mb-2 font-semibold">Não foi possível concluir o cadastro. Verifica os dados indicados:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-6">
                <a href="{{ route('auth.google.redirect') }}" class="w-full inline-flex items-center justify-center gap-3 py-3 px-4 border border-gray-300 rounded-xl shadow-sm bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.6 3.9-5.5 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.6 12 2.6 6.9 2.6 2.8 6.7 2.8 11.8S6.9 21 12 21c6.9 0 9.1-4.8 9.1-7.3 0-.5-.1-.9-.1-1.2H12z"/>
                    </svg>
                    Criar conta com Google
                </a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8">
                <button
                    type="button"
                    @click="accountType = 'user'"
                    :class="accountType === 'user' ? 'border-brand bg-orange-50 text-brand' : 'border-gray-100 text-gray-400 hover:border-orange-200'"
                    class="flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all"
                >
                    <i data-lucide="user" class="w-6 h-6 mb-2"></i>
                    <span class="text-sm font-semibold">Usuario</span>
                </button>
                <button
                    type="button"
                    @click="accountType = 'company'"
                    :class="accountType === 'company' ? 'border-brand bg-orange-50 text-brand' : 'border-gray-100 text-gray-400 hover:border-orange-200'"
                    class="flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all"
                >
                    <i data-lucide="building-2" class="w-6 h-6 mb-2"></i>
                    <span class="text-sm font-semibold">Farmácia</span>
                </button>
                <button
                    type="button"
                    @click="accountType = 'needy'"
                    :class="accountType === 'needy' ? 'border-brand bg-orange-50 text-brand' : 'border-gray-100 text-gray-400 hover:border-orange-200'"
                    class="flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all"
                >
                    <i data-lucide="heart-handshake" class="w-6 h-6 mb-2"></i>
                    <span class="text-sm font-semibold">Necessitado</span>
                </button>
                <button
                    type="button"
                    @click="accountType = 'hospital'"
                    :class="accountType === 'hospital' ? 'border-brand bg-orange-50 text-brand' : 'border-gray-100 text-gray-400 hover:border-orange-200'"
                    class="flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all"
                >
                    <i data-lucide="heart-pulse" class="w-6 h-6 mb-2"></i>
                    <span class="text-sm font-semibold">Hospital</span>
                </button>
            </div>

            <p class="-mt-4 mb-5 text-xs text-gray-600"><span class="font-bold text-red-600">*</span> Campos obrigatórios. Alguns campos dependem do perfil selecionado.</p>

            <form
                class="space-y-6"
                id="registration-form"
                action="{{ route('register') }}"
                method="POST"
                enctype="multipart/form-data"
                x-data="Object.assign(registerLocation(), { password: '', passwordConfirmation: '', showPassword: false, showPasswordConfirmation: false, submitting: false })"
                @submit="if (submitting) { $event.preventDefault(); return; } if (!validateBeforeSubmit($event, accountType)) { return; } submitting = true"
            >
                @csrf
                <input type="hidden" name="type" :value="accountType">
                <input type="hidden" name="account_type" :value="accountType === 'company' ? 'company' : (accountType === 'hospital' ? 'hospital' : 'user')">
                <input type="hidden" name="location_accuracy" id="register_location_accuracy" value="{{ old('location_accuracy') }}">

                <div class="rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-xs text-orange-800" x-show="accountType === 'user'" x-cloak>
                    A localizacao e opcional para Usuario e pode ser configurada depois no perfil.
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                     <div>
                        <label class="block text-sm font-medium text-gray-700">Nome Completo <span class="text-red-600">*</span></label>
                        <div class="mt-1">
                            <input type="text" name="name" value="{{ old('name') }}" required autocomplete="name" class="appearance-none block w-full min-h-11 px-3 py-2 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-brand focus:border-brand sm:text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email <span class="text-red-600">*</span></label>
                        <div class="mt-1">
                            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="appearance-none block w-full min-h-11 px-3 py-2 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-brand focus:border-brand sm:text-sm" />
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Telefone <span class="text-red-600">*</span></label>
                        <div class="mt-1 flex gap-3">
                            <select name="phone_country_code" required autocomplete="tel-country-code" class="w-32 shrink-0 min-h-11 px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                                <option value="+244" {{ old('phone_country_code', '+244') === '+244' ? 'selected' : '' }}>Angola +244</option>
                                <option value="+258" {{ old('phone_country_code') === '+258' ? 'selected' : '' }}>Mocambique +258</option>
                                <option value="+351" {{ old('phone_country_code') === '+351' ? 'selected' : '' }}>Portugal +351</option>
                                <option value="+55" {{ old('phone_country_code') === '+55' ? 'selected' : '' }}>Brasil +55</option>
                                <option value="+27" {{ old('phone_country_code') === '+27' ? 'selected' : '' }}>Africa do Sul +27</option>
                                <option value="+1" {{ old('phone_country_code') === '+1' ? 'selected' : '' }}>EUA +1</option>
                            </select>
                            <input type="tel" name="phone_number" value="{{ old('phone_number') }}" required autocomplete="tel-national" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="min-w-0 min-h-11 flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" placeholder="Ex: 924778157" />
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Exemplo: Angola +244 924778157</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Senha <span class="text-red-600">*</span></label>
                    <div class="mt-1 relative">
                        <input :type="showPassword ? 'text' : 'password'" name="password" autocomplete="new-password" x-model="password" required class="appearance-none block w-full min-h-11 px-3 py-2 pr-24 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-brand focus:border-brand sm:text-sm" />
                        <button type="button" @click="showPassword = !showPassword" :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'" class="absolute inset-y-0 right-0 min-w-11 px-3 text-sm font-medium text-gray-500 hover:text-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-inset">
                            <span x-text="showPassword ? 'Ocultar' : 'Mostrar'"></span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Confirmar Senha <span class="text-red-600">*</span></label>
                    <div class="mt-1 relative">
                        <input :type="showPasswordConfirmation ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password" x-model="passwordConfirmation" required class="appearance-none block w-full min-h-11 px-3 py-2 pr-24 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-brand focus:border-brand sm:text-sm" />
                        <button type="button" @click="showPasswordConfirmation = !showPasswordConfirmation" :aria-label="showPasswordConfirmation ? 'Ocultar confirmação da senha' : 'Mostrar confirmação da senha'" class="absolute inset-y-0 right-0 min-w-11 px-3 text-sm font-medium text-gray-500 hover:text-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-inset">
                            <span x-text="showPasswordConfirmation ? 'Ocultar' : 'Mostrar'"></span>
                        </button>
                    </div>
                    <p x-cloak x-show="passwordConfirmation.length > 0 && password !== passwordConfirmation" class="mt-2 text-sm text-red-600">
                        As senhas nao coincidem.
                    </p>
                </div>

                <div x-show="accountType === 'user' || accountType === 'needy'" x-cloak>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Grupo Sanguineo <span x-show="accountType === 'needy'" class="text-red-600">*</span>
                        </label>
                        <select name="blood_group" :required="accountType === 'needy'" class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                            <option value="">Selecione...</option>
                            <option {{ old('blood_group') === 'A+' ? 'selected' : '' }}>A+</option>
                            <option {{ old('blood_group') === 'A-' ? 'selected' : '' }}>A-</option>
                            <option {{ old('blood_group') === 'O+' ? 'selected' : '' }}>O+</option>
                            <option {{ old('blood_group') === 'O-' ? 'selected' : '' }}>O-</option>
                            <option {{ old('blood_group') === 'B+' ? 'selected' : '' }}>B+</option>
                            <option {{ old('blood_group') === 'B-' ? 'selected' : '' }}>B-</option>
                            <option {{ old('blood_group') === 'AB+' ? 'selected' : '' }}>AB+</option>
                            <option {{ old('blood_group') === 'AB-' ? 'selected' : '' }}>AB-</option>
                        </select>
                    </div>
                </div>

                <div x-show="accountType === 'company'" x-cloak>
                    <div class="space-y-4 bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <h3 class="font-semibold text-gray-800">Registo de Farmácia</h3>
                        <p class="text-sm text-gray-600">O estabelecimento só será publicado depois da análise dos dados e da licença pela equipa Facilita.</p>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nome comercial <span class="text-red-600">*</span></label>
                            <input type="text" name="company_name" value="{{ old('company_name') }}" :required="accountType === 'company'" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nome legal</label>
                            <input type="text" name="legal_name" value="{{ old('legal_name') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">NIF <span class="text-red-600">*</span></label>
                            <input type="text" name="nif" value="{{ old('nif') }}" :required="accountType === 'company'" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                        </div>
                        <input type="hidden" name="category" value="Farmacia">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div><label class="block text-sm font-medium text-gray-700">Telefone institucional <span class="text-red-600">*</span></label><input name="business_phone" :required="accountType === 'company'" value="{{ old('business_phone') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Email institucional <span class="text-red-600">*</span></label><input type="email" name="business_email" :required="accountType === 'company'" value="{{ old('business_email', old('email')) }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Província <span class="text-red-600">*</span></label><input name="province" :required="accountType === 'company'" value="{{ old('province') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Município <span class="text-red-600">*</span></label><input name="municipality" :required="accountType === 'company'" value="{{ old('municipality') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Bairro</label><input name="bairro" value="{{ old('bairro') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Morada <span class="text-red-600">*</span></label><input name="address" :required="accountType === 'company'" value="{{ old('address') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Responsável pelo estabelecimento <span class="text-red-600">*</span></label><input name="responsible_name" :required="accountType === 'company'" value="{{ old('responsible_name', old('name')) }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Cargo/função</label><input name="responsible_role" value="{{ old('responsible_role') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Telefone do responsável <span class="text-red-600">*</span></label><input name="responsible_phone" :required="accountType === 'company'" value="{{ old('responsible_phone') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Número/licença <span class="text-red-600">*</span></label><input name="license_number" :required="accountType === 'company'" value="{{ old('license_number') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div class="md:col-span-2"><label class="block text-sm font-medium text-gray-700">Documento de licenciamento (PDF/JPG/PNG, até 5 MB) <span class="text-red-600">*</span></label><input type="file" name="pharmacy_license" :required="accountType === 'company'" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full rounded-lg border border-gray-300 p-2"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Abre às</label><input type="time" name="opening_time" value="{{ old('opening_time') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Fecha às</label><input type="time" name="closing_time" value="{{ old('closing_time') }}" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                        </div>
                        <label class="flex items-start gap-2 text-sm text-gray-700"><input type="checkbox" name="pharmacy_location_authorized" value="1" {{ old('pharmacy_location_authorized') ? 'checked' : '' }}><span>Autorizo guardar as coordenadas do estabelecimento para funcionalidades de localização. Sem autorização, serão usadas apenas província, município e bairro.</span></label>
                    </div>
                </div>

                <div x-show="accountType === 'hospital'" x-cloak>
                    <div class="space-y-4 bg-red-50 p-4 rounded-lg border border-red-100">
                        <h3 class="font-semibold text-gray-800">Cadastro Hospitalar (Verificacao Obrigatoria)</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Nome oficial <span class="text-red-600">*</span></label>
                                <input type="text" name="hospital_nome_oficial" value="{{ old('hospital_nome_oficial') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tipo <span class="text-red-600">*</span></label>
                                <select name="hospital_tipo" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                                    <option value="">Selecione...</option>
                                    <option value="publico" {{ old('hospital_tipo') === 'publico' ? 'selected' : '' }}>Publico</option>
                                    <option value="privado" {{ old('hospital_tipo') === 'privado' ? 'selected' : '' }}>Privado</option>
                                    <option value="clinica" {{ old('hospital_tipo') === 'clinica' ? 'selected' : '' }}>Clinica</option>
                                    <option value="banco_sangue" {{ old('hospital_tipo') === 'banco_sangue' ? 'selected' : '' }}>Banco de Sangue</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">NIF <span class="text-red-600">*</span></label>
                                <input type="text" name="hospital_nif" value="{{ old('hospital_nif') }}" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email institucional <span class="text-red-600">*</span></label>
                                <input type="email" name="hospital_email_institucional" value="{{ old('hospital_email_institucional') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Telefone institucional <span class="text-red-600">*</span></label>
                                <input type="text" name="hospital_telefone_institucional" value="{{ old('hospital_telefone_institucional') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Provincia <span class="text-red-600">*</span></label>
                                <input type="text" name="hospital_provincia" value="{{ old('hospital_provincia') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Municipio <span class="text-red-600">*</span></label>
                                <input type="text" name="hospital_municipio" value="{{ old('hospital_municipio') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Bairro (Opcional)</label>
                                <input type="text" name="hospital_bairro" value="{{ old('hospital_bairro') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Licenca sanitaria (upload) <span class="text-red-600">*</span></label>
                                <input type="file" name="hospital_licenca" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-brand focus:border-brand" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Endereco completo <span class="text-red-600">*</span></label>
                                <input type="text" name="hospital_endereco" value="{{ old('hospital_endereco') }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" />
                            </div>
                        </div>
                    </div>
                </div>

                <div x-show="accountType === 'needy'" x-cloak>
                    <div class="space-y-4 bg-orange-50 p-4 rounded-lg border border-orange-100">
                         <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                            <i data-lucide="heart-handshake" class="w-4 h-4 text-brand"></i>
                            Dados do Pedido de Ajuda
                         </h3>
                         <div>
                            <label class="block text-sm font-medium text-gray-700">Descreva sua situacao <span class="text-red-600">*</span></label>
                            <textarea name="description" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>

                <div x-show="accountType === 'company' || accountType === 'needy' || accountType === 'hospital'" x-cloak>
                    <div class="space-y-4 bg-white p-4 rounded-lg border border-orange-200">
                        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4 text-brand"></i>
                            Localizacao do estabelecimento
                        </h3>
                        <p class="text-xs text-gray-600">
                            A posição da farmácia é opcional e só será guardada com autorização. Necessitados e hospitais continuam a informar a localização conforme o fluxo existente.
                        </p>

                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                @click="useCurrentLocation()"
                                class="px-4 py-2 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors"
                            >
                                Usar localizacao atual
                            </button>
                            <button
                                type="button"
                                @click="openMapPicker()"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors"
                            >
                                Marcar localizacao no mapa
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-[1fr_auto] gap-2">
                            <input
                                type="text"
                                x-model="searchQuery"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700"
                                placeholder="Buscar local no mapa (bairro, rua, cidade)"
                            >
                            <button
                                type="button"
                                @click="searchInMap()"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors"
                            >
                                Buscar no mapa
                            </button>
                        </div>

                        <div id="register_map_wrap" class="hidden">
                            <div id="register_map" class="w-full h-64 rounded-xl border border-gray-200"></div>
                            <p class="mt-2 text-xs text-gray-500">Clique no mapa para marcar a localizacao exata.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <div>
                                    <label class="block text-xs text-gray-600 mb-1">Latitude <span x-show="accountType === 'needy' || accountType === 'hospital'" class="text-red-600">*</span></label>
                                <input
                                    type="number"
                                    step="0.0000001"
                                    min="-90"
                                    max="90"
                                    name="location_latitude"
                                    id="register_location_latitude"
                                    value="{{ old('location_latitude') }}"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700"
                                    placeholder="-8.8383"
                                >
                            </div>
                            <div>
                                    <label class="block text-xs text-gray-600 mb-1">Longitude <span x-show="accountType === 'needy' || accountType === 'hospital'" class="text-red-600">*</span></label>
                                <input
                                    type="number"
                                    step="0.0000001"
                                    min="-180"
                                    max="180"
                                    name="location_longitude"
                                    id="register_location_longitude"
                                    value="{{ old('location_longitude') }}"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700"
                                    placeholder="13.2344"
                                >
                            </div>
                        </div>
                        <input type="hidden" name="hospital_latitude" id="register_hospital_latitude" value="{{ old('hospital_latitude') }}">
                        <input type="hidden" name="hospital_longitude" id="register_hospital_longitude" value="{{ old('hospital_longitude') }}">

                        <p x-show="locationMessage" x-text="locationMessage" class="text-xs text-gray-700"></p>
                    </div>
                </div>

                <button type="submit" :disabled="submitting || (passwordConfirmation.length > 0 && password !== passwordConfirmation)" :aria-busy="submitting" :class="submitting || (passwordConfirmation.length > 0 && password !== passwordConfirmation) ? 'opacity-70 cursor-not-allowed' : ''" class="w-full min-h-12 flex items-center justify-center gap-2 py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-brand hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 transition-colors disabled:cursor-wait" aria-live="polite">
                    <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span x-text="submitting ? 'A criar a tua conta...' : 'Criar conta'">Criar conta</span>
                </button>
            </form>

            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">Ja tem uma conta?</span>
                    </div>
                </div>
                <div class="mt-6">
                    <a href="{{ route('login') }}" class="w-full inline-flex justify-center py-3 px-4 border border-gray-300 rounded-xl shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 transition-colors">
                        Fazer Login
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
        function registerLocation() {
            return {
                map: null,
                marker: null,
                locationMessage: '',
                searchQuery: '',
                setCoords(lat, lng, accuracy = '') {
                    document.getElementById('register_location_latitude').value = String(lat);
                    document.getElementById('register_location_longitude').value = String(lng);
                    document.getElementById('register_location_accuracy').value = String(accuracy || '');
                    const hospitalLat = document.getElementById('register_hospital_latitude');
                    const hospitalLng = document.getElementById('register_hospital_longitude');
                    if (hospitalLat) hospitalLat.value = String(lat);
                    if (hospitalLng) hospitalLng.value = String(lng);
                },
                useCurrentLocation() {
                    this.locationMessage = '';
                    if (!navigator.geolocation) {
                        this.locationMessage = 'Geolocalizacao nao suportada neste dispositivo.';
                        return;
                    }

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const lat = position.coords.latitude;
                            const lng = position.coords.longitude;
                            this.setCoords(lat, lng, position.coords.accuracy);
                            this.locationMessage = 'Localizacao atual capturada com sucesso.';
                            this.openMapPicker(lat, lng);
                        },
                        () => {
                            this.locationMessage = 'Nao foi possivel obter sua localizacao atual.';
                        },
                        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                    );
                },
                openMapPicker(initialLat = null, initialLng = null) {
                    const wrap = document.getElementById('register_map_wrap');
                    const mapEl = document.getElementById('register_map');
                    if (!wrap || !mapEl || typeof L === 'undefined') return;

                    wrap.classList.remove('hidden');

                    const currentLat = parseFloat(document.getElementById('register_location_latitude').value || '');
                    const currentLng = parseFloat(document.getElementById('register_location_longitude').value || '');
                    const startLat = Number.isFinite(initialLat) ? initialLat : (Number.isFinite(currentLat) ? currentLat : -8.8383);
                    const startLng = Number.isFinite(initialLng) ? initialLng : (Number.isFinite(currentLng) ? currentLng : 13.2344);

                    if (!this.map) {
                        this.map = L.map('register_map').setView([startLat, startLng], 13);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; OpenStreetMap'
                        }).addTo(this.map);

                        const self = this;
                        const locateControl = L.control({ position: 'topright' });
                        locateControl.onAdd = function () {
                            const button = L.DomUtil.create('button');
                            button.type = 'button';
                            button.title = 'Ir para minha localizacao';
                            button.innerHTML = '&#x2316;';
                            button.style.width = '34px';
                            button.style.height = '34px';
                            button.style.borderRadius = '10px';
                            button.style.border = '1px solid #d1d5db';
                            button.style.background = '#ffffff';
                            button.style.color = '#111827';
                            button.style.fontSize = '18px';
                            button.style.fontWeight = '700';
                            button.style.cursor = 'pointer';
                            button.style.boxShadow = '0 2px 6px rgba(0,0,0,0.12)';
                            button.style.lineHeight = '1';

                            L.DomEvent.disableClickPropagation(button);
                            L.DomEvent.on(button, 'click', function () {
                                self.useCurrentLocation();
                            });

                            return button;
                        };
                        locateControl.addTo(this.map);

                        this.map.on('click', (event) => {
                            const { lat, lng } = event.latlng;
                            if (!this.marker) {
                                this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
                                this.marker.on('dragend', (dragEvent) => {
                                    const pos = dragEvent.target.getLatLng();
                                    this.setCoords(pos.lat, pos.lng, '');
                                });
                            } else {
                                this.marker.setLatLng([lat, lng]);
                            }
                            this.setCoords(lat, lng, '');
                            this.locationMessage = 'Localizacao marcada no mapa.';
                        });
                    } else {
                        this.map.setView([startLat, startLng], 13);
                        setTimeout(() => this.map.invalidateSize(), 200);
                    }

                    if (!this.marker && Number.isFinite(currentLat) && Number.isFinite(currentLng)) {
                        this.marker = L.marker([currentLat, currentLng], { draggable: true }).addTo(this.map);
                        this.marker.on('dragend', (dragEvent) => {
                            const pos = dragEvent.target.getLatLng();
                            this.setCoords(pos.lat, pos.lng, '');
                        });
                    } else if (this.marker && Number.isFinite(startLat) && Number.isFinite(startLng)) {
                        this.marker.setLatLng([startLat, startLng]);
                    }
                },
                async searchInMap() {
                    const query = (this.searchQuery || '').trim();
                    if (!query) {
                        this.locationMessage = 'Digite um local para buscar no mapa.';
                        return;
                    }

                    this.openMapPicker();

                    try {
                        const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`;
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error('Falha');
                        const data = await res.json();
                        if (!Array.isArray(data) || !data.length) {
                            this.locationMessage = 'Nenhum resultado encontrado para esta busca.';
                            return;
                        }
                        const lat = parseFloat(data[0].lat);
                        const lng = parseFloat(data[0].lon);
                        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                            this.locationMessage = 'Nao foi possivel interpretar o resultado da busca.';
                            return;
                        }

                        this.map.setView([lat, lng], 15);
                        if (!this.marker) {
                            this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
                            this.marker.on('dragend', (dragEvent) => {
                                const pos = dragEvent.target.getLatLng();
                                this.setCoords(pos.lat, pos.lng, '');
                            });
                        } else {
                            this.marker.setLatLng([lat, lng]);
                        }
                        this.setCoords(lat, lng, '');
                        this.locationMessage = 'Local encontrado e marcado no mapa.';
                    } catch (e) {
                        this.locationMessage = 'Nao foi possivel buscar este local no mapa.';
                    }
                },
                validateBeforeSubmit(event, accountType) {
                    const lat = document.getElementById('register_location_latitude').value;
                    const lng = document.getElementById('register_location_longitude').value;
                    if (accountType === 'company') {
                        const consent = document.querySelector('[name="pharmacy_location_authorized"]');
                        if (consent && consent.checked && (!lat || !lng)) {
                            event.preventDefault();
                            this.locationMessage = 'Autoriza a localização apenas se marcares a posição do estabelecimento no mapa.';
                            return false;
                        }
                        return true;
                    }
                    if (accountType !== 'needy' && accountType !== 'hospital') return true;
                    if (!lat || !lng) {
                        event.preventDefault();
                        this.locationMessage = 'Para Empresa, Necessitado e Hospital, a localizacao e obrigatoria. Use GPS atual ou marque no mapa.';
                        return false;
                    }

                    if (accountType === 'hospital') {
                        const hospitalLat = document.getElementById('register_hospital_latitude');
                        const hospitalLng = document.getElementById('register_hospital_longitude');
                        if (hospitalLat && !hospitalLat.value) hospitalLat.value = lat;
                        if (hospitalLng && !hospitalLng.value) hospitalLng.value = lng;

                        const requiredHospitalFields = [
                            'hospital_nome_oficial',
                            'hospital_tipo',
                            'hospital_nif',
                            'hospital_email_institucional',
                            'hospital_telefone_institucional',
                            'hospital_provincia',
                            'hospital_municipio',
                            'hospital_endereco',
                            'hospital_licenca',
                        ];
                        for (const field of requiredHospitalFields) {
                            const input = document.querySelector(`[name="${field}"]`);
                            if (!input) continue;
                            const value = (input.type === 'file')
                                ? (input.files && input.files.length ? '1' : '')
                                : (input.value || '').trim();
                            if (!value) {
                                event.preventDefault();
                                this.locationMessage = 'Preencha todos os campos obrigatorios do cadastro hospitalar.';
                                return false;
                            }
                        }
                    }

                    return true;
                }
            };
        }
    </script>
    <script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const firstErrorName = @json(array_key_first($errors->messages()));
                const fields = Array.from(document.querySelectorAll('#registration-form [name]'));
                const firstErrorField = fields.find((field) => field.name === firstErrorName && field.type !== 'hidden' && field.getClientRects().length > 0);
                (firstErrorField || document.getElementById('registration-errors'))?.focus();
            });
        </script>
    @endif
</body>
</html>
