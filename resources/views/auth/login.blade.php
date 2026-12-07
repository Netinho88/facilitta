<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Facilita - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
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
            Entrar na conta
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Acesse para continuar na plataforma
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-xl">
        <div class="bg-white py-8 px-4 shadow-xl shadow-orange-900/5 sm:rounded-2xl sm:px-10 border border-gray-100">
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form class="space-y-6" method="POST" action="{{ route('login') }}" x-data="{ showPassword: false, submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <div class="mt-1">
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror class="appearance-none block w-full min-h-11 px-3 py-2 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-brand focus:border-brand sm:text-sm" />
                    </div>
                    @error('email')<p id="login-email-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Senha</label>
                    <div class="mt-1 relative">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror class="appearance-none block w-full min-h-11 px-3 py-2 pr-24 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-brand focus:border-brand sm:text-sm" />
                        <button type="button" @click="showPassword = !showPassword" :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'" class="absolute inset-y-0 right-0 min-w-11 px-3 text-sm font-medium text-gray-500 hover:text-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-inset">
                            <span x-text="showPassword ? 'Ocultar' : 'Mostrar'"></span>
                        </button>
                    </div>
                    @error('password')<p id="login-password-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between">
                    <label for="remember_me" class="inline-flex items-center text-sm text-gray-600">
                        <input id="remember_me" type="checkbox" name="remember" class="rounded border-gray-300 text-brand shadow-sm focus:border-brand focus:ring focus:ring-brand/30 focus:ring-opacity-50">
                        <span class="ml-2">Lembrar-me</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a class="text-sm font-medium text-brand hover:underline" href="{{ route('password.request') }}">
                            Esqueceu a senha?
                        </a>
                    @endif
                </div>

                <button type="submit" :disabled="submitting" :aria-busy="submitting" :class="submitting ? 'opacity-80 cursor-wait' : ''" class="w-full min-h-12 flex items-center justify-center gap-2 py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-brand hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 transition-colors disabled:cursor-wait" aria-live="polite">
                    <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span x-text="submitting ? 'A entrar...' : 'Entrar'">Entrar</span>
                </button>
            </form>

            <div class="mt-4">
                <a href="{{ route('auth.google.redirect') }}" class="w-full inline-flex items-center justify-center gap-3 py-3 px-4 border border-gray-300 rounded-xl shadow-sm bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.6 3.9-5.5 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.6 12 2.6 6.9 2.6 2.8 6.7 2.8 11.8S6.9 21 12 21c6.9 0 9.1-4.8 9.1-7.3 0-.5-.1-.9-.1-1.2H12z"/>
                    </svg>
                    Continuar com Google
                </a>
            </div>

            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">Ainda nao tem conta?</span>
                    </div>
                </div>
                <div class="mt-6">
                    <a href="{{ route('register') }}" class="w-full inline-flex justify-center py-3 px-4 border border-gray-300 rounded-xl shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 transition-colors">
                        Criar conta
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
