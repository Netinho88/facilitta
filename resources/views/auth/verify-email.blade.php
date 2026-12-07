<x-guest-layout>
    <x-auth-card>
        <x-slot name="logo">
            <a href="/">
                <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
            </a>
        </x-slot>

        <div class="mb-4 text-sm text-gray-600">
            A tua conta já está ativa. Podes continuar a usar o Facilita. Para carregar saldo na carteira, confirma o email enviando o link abaixo. Se preferires, podes fazer isso mais tarde.
        </div>

        @if (session('verification-link-failed'))
            <div role="alert" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                A conta foi criada, mas não foi possível enviar o email de verificação neste momento. Podes tentar novamente abaixo; se o problema continuar, contacta o suporte.
            </div>
        @endif

        @if (session('status') == 'verification-link-sent')
            <div class="mb-4 font-medium text-sm text-green-600">
                Foi enviado um novo link de confirmação para o teu email.
            </div>
        @endif

        <div class="mt-4 flex items-center justify-between">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf

                <div>
                    <x-button>
                        Enviar email de confirmação
                    </x-button>
                </div>
            </form>

            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-brand underline">Continuar para o Facilita</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900">
                    {{ __('Log Out') }}
                </button>
            </form>
        </div>
    </x-auth-card>
</x-guest-layout>
