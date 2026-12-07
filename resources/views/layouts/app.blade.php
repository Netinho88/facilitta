<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Facilita - @yield('title', 'Dashboard')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --app-bg: #f7f7f8;
            --surface: #ffffff;
            --surface-muted: #f3f4f6;
            --border: #e5e7eb;
            --text: #1f2937;
            --muted: #6b7280;
            --primary: #d92d20;
            --primary-soft: #fdecec;
            --primary-dark: #b42318;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--app-bg);
            color: var(--text);
        }

        [x-cloak] { display: none !important; }

        .dark .bg-white { background-color: #0f172a; }
        .dark .bg-gray-50 { background-color: #0b1220; }
        .dark .bg-gray-100 { background-color: #111827; }
        .dark .border-gray-100 { border-color: #1f2937; }
        .dark .border-gray-200 { border-color: #334155; }
        .dark .text-gray-900 { color: #f1f5f9; }
        .dark .text-gray-800 { color: #e2e8f0; }
        .dark .text-gray-700 { color: #cbd5e1; }
        .dark .text-gray-600 { color: #94a3b8; }
        .dark .text-gray-500 { color: #94a3b8; }
        .dark .text-gray-400 { color: #64748b; }
        .dark input,
        .dark textarea,
        .dark select {
            background-color: #0b1220;
            border-color: #334155;
            color: #e2e8f0;
        }
        .dark input::placeholder,
        .dark textarea::placeholder {
            color: #64748b;
        }
    </style>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            DEFAULT: '#D92D20',
                            50: '#FEF2F2',
                            100: '#FEE2E2',
                            200: '#FECACA',
                            300: '#FCA5A5',
                            400: '#F87171',
                            500: '#EF4444',
                            600: '#D92D20',
                            700: '#B42318',
                            800: '#991B1B',
                            900: '#7F1D1D',
                        },
                        primary: {
                            DEFAULT: '#D92D20',
                            hover: '#B42318',
                            soft: '#FDECEC',
                        }
                    }
                }
            }
        }
    </script>
    <script>
        (function () {
            const stored = localStorage.getItem('theme');
            const theme = stored === 'dark' ? 'dark' : 'light';
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
            window.toggleTheme = function () {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            };
        })();
    </script>
    <script>
        document.addEventListener('alpine:init', () => {
            if (window.Alpine && !Alpine.store('chat')) {
                const storedUnread = parseInt(localStorage.getItem('chat_unread') || '0', 10);
                Alpine.store('chat', { unread: Number.isNaN(storedUnread) ? 0 : storedUnread });
            }
            if (window.Alpine && !Alpine.store('cart')) {
                const stored = parseInt(localStorage.getItem('cart_count') || '0', 10);
                Alpine.store('cart', { count: Number.isNaN(stored) ? 0 : stored });
            }
        });
    </script>
    <script>
        window.initLocationPermissionFlow = function () {
            const body = document.body;
            if (!body) return;

            const endpoint = body.dataset.locationEndpoint;
            const csrf = body.dataset.csrfToken;
            const requiresLocation = body.dataset.requiresLocation === '1';
            if (!endpoint || !csrf || !requiresLocation) return;

            const modal = document.getElementById('location-permission-modal');
            const intro = document.getElementById('location-state-intro');
            const denied = document.getElementById('location-state-denied');
            const success = document.getElementById('location-state-success');
            const settingsGuide = document.getElementById('location-state-settings-guide');
            if (!modal || !intro || !denied || !success || !settingsGuide) return;

            const LS_PROMPTED = 'facilita_location_prompted';
            const LS_STATUS = 'facilita_location_status';

            let watcherId = null;
            let lastSentAt = 0;

            const showState = (state) => {
                intro.classList.toggle('hidden', state !== 'intro');
                denied.classList.toggle('hidden', state !== 'denied');
                success.classList.toggle('hidden', state !== 'success');
                settingsGuide.classList.toggle('hidden', state !== 'settings-guide');
            };

            const openModal = (state) => {
                showState(state);
                modal.classList.remove('hidden');
            };

            const closeModal = () => {
                modal.classList.add('hidden');
            };

            const sendLocation = async (position) => {
                const now = Date.now();
                if (now - lastSentAt < 30000) return;
                lastSentAt = now;

                try {
                    await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude,
                            accuracy: position.coords.accuracy,
                        }),
                    });
                } catch (e) {
                    // silent
                }
            };

            const startRealtime = () => {
                if (!navigator.geolocation || watcherId !== null) return;
                const options = { enableHighAccuracy: true, timeout: 12000, maximumAge: 5000 };
                watcherId = navigator.geolocation.watchPosition(sendLocation, () => {}, options);
            };

            const requestPermission = (showSuccess) => {
                if (!navigator.geolocation) {
                    openModal('denied');
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    async (position) => {
                        localStorage.setItem(LS_STATUS, 'granted');
                        await sendLocation(position);
                        startRealtime();
                        if (showSuccess) {
                            openModal('success');
                        } else {
                            closeModal();
                        }
                    },
                    () => {
                        localStorage.setItem(LS_STATUS, 'denied');
                        openModal('denied');
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );
            };

            document.querySelectorAll('[data-location-action]').forEach((button) => {
                button.addEventListener('click', () => {
                    const action = button.dataset.locationAction;
                    if (action === 'allow') {
                        localStorage.setItem(LS_PROMPTED, '1');
                        requestPermission(true);
                    } else if (action === 'skip') {
                        localStorage.setItem(LS_PROMPTED, '1');
                        localStorage.setItem(LS_STATUS, 'skipped');
                        closeModal();
                    } else if (action === 'settings') {
                        openModal('settings-guide');
                    } else if (action === 'back-denied') {
                        openModal('denied');
                    } else if (action === 'continue-without') {
                        localStorage.setItem(LS_STATUS, 'skipped');
                        closeModal();
                    } else if (action === 'close-success') {
                        closeModal();
                    } else if (action === 'retry') {
                        requestPermission(true);
                    }
                });
            });

            const promptedBefore = localStorage.getItem(LS_PROMPTED) === '1';
            const status = localStorage.getItem(LS_STATUS);

            if (!promptedBefore) {
                openModal('intro');
                return;
            }

            if (status === 'granted') {
                requestPermission(false);
                return;
            }

            if (status === 'denied') {
                openModal('denied');
            }
        };
    </script>
    <script>
        window.applyLocalSearch = function (query) {
            const root = document.querySelector('main');
            if (!root) return;
            const normalized = (query || '').toLowerCase().trim();
            let items = Array.from(root.querySelectorAll('[data-search-item]'));
            if (!items.length) {
                items = Array.from(root.children).filter((el) => !el.hasAttribute('data-search-ignore'));
            }
            let visibleCount = 0;
            items.forEach((el) => {
                const text = (el.dataset.searchText || el.innerText || '').toLowerCase();
                const show = !normalized || text.includes(normalized);
                el.hidden = !show;
                if (show) visibleCount += 1;
            });
            const empty = document.querySelector('[data-search-empty]');
            if (empty) {
                empty.hidden = visibleCount > 0;
            }
            window.dispatchEvent(new CustomEvent('local-search', { detail: { query: normalized, count: visibleCount } }));
        };

        window.cartStore = function () {
            return {
                count: 0,
                initCart() {
                    this.refresh();
                    setInterval(() => this.refresh(), 3000);
                    window.addEventListener('cart:updated', (event) => {
                        if (typeof event.detail?.count === 'number') {
                            this.count = event.detail.count;
                            localStorage.setItem('cart_count', String(this.count));
                            if (window.Alpine && Alpine.store('cart')) {
                                Alpine.store('cart').count = this.count;
                            }
                        }
                    });
                },
                async refresh() {
                    try {
                        const res = await fetch(`{{ route('cart.count') }}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.count = data.count || 0;
                        localStorage.setItem('cart_count', String(this.count));
                        if (window.Alpine && Alpine.store('cart')) {
                            Alpine.store('cart').count = this.count;
                        }
                    } catch (e) {
                        // silent
                    }
                }
            };
        };

        window.chatStore = function () {
            return {
                unread: 0,
                initChat() {
                    const storedUnread = parseInt(localStorage.getItem('chat_unread') || '0', 10);
                    this.unread = Number.isNaN(storedUnread) ? 0 : storedUnread;
                    if (window.Alpine && Alpine.store('chat')) {
                        Alpine.store('chat').unread = this.unread;
                    }
                    this.refresh();
                    setInterval(() => this.refresh(), 3000);
                },
                async refresh() {
                    try {
                        const res = await fetch(`{{ route('chat.unread') }}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.unread = data.unread || 0;
                        localStorage.setItem('chat_unread', String(this.unread));
                        if (window.Alpine && Alpine.store('chat')) {
                            Alpine.store('chat').unread = this.unread;
                        }
                    } catch (e) {
                        // silent
                    }
                }
            };
        };

        window.orderStore = function () {
            return {
                pendingOrders: 0,
                initOrders() {
                    this.refresh();
                    setInterval(() => this.refresh(), 3000);
                },
                async refresh() {
                    try {
                        const res = await fetch(`{{ route('orders.pendingCount') }}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.pendingOrders = data.count || 0;
                    } catch (e) {
                        // silent
                    }
                }
            };
        };

        window.showToast = function (message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = `px-4 py-3 rounded-xl text-sm font-semibold shadow-lg border ${type === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-600 border-red-200'}`;
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0');
                toast.classList.add('translate-y-2');
                setTimeout(() => toast.remove(), 300);
            }, 2200);
        };

        window.addToCart = async function (productId, button, form = null) {
            const target = form ? form.action : (productId ? `{{ url('/dashboard/cart/add') }}/${productId}` : null);
            if (!target) return;
            if (button) {
                button.disabled = true;
                button.dataset.originalText = button.dataset.originalText || button.innerText;
                button.innerText = 'Adicionando...';
            }
            try {
                const res = await fetch(target, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: form ? new FormData(form) : undefined,
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Falha ao adicionar');
                window.dispatchEvent(new CustomEvent('cart:updated', { detail: { count: data.count || 0 } }));
                const totalEl = document.querySelector('[data-cart-total]');
                if (totalEl && typeof data.cart_total === 'number') {
                    totalEl.dataset.total = data.cart_total.toFixed(2);
                    totalEl.textContent = `AOA ${data.cart_total.toFixed(2).replace('.', ',')}`;
                }
                window.showToast('Adicionado ao carrinho');
            } catch (e) {
                window.showToast(e.message || 'Nao foi possivel adicionar', 'error');
                // silent
            } finally {
                if (button) {
                    button.disabled = false;
                    button.innerText = button.dataset.originalText || 'Adicionar';
                }
            }
        };

        window.navbarSearch = function () {
            return {
                query: '',
                open: false,
                loading: false,
                results: { products: [], hospitals: [], companies: [], users: [], needy: [], help_requests: [], blood: [], categories: [], entertainment: [] },
                timer: null,
                scope: 'global',
                init() {
                    this.$watch('query', (value) => {
                        const q = (value || '').trim();
                        if (this.timer) clearTimeout(this.timer);
                        if (!q) {
                            this.results = { products: [], hospitals: [], companies: [], users: [], needy: [], help_requests: [], blood: [], categories: [], entertainment: [] };
                            this.open = false;
                            return;
                        }
                        this.timer = setTimeout(async () => {
                            this.loading = true;
                            this.open = true;
                            try {
                                const res = await fetch(`{{ route('search.global') }}?q=${encodeURIComponent(q)}`, {
                                    headers: { 'Accept': 'application/json' }
                                });
                                if (!res.ok) throw new Error('Falha na busca');
                                const data = await res.json();
                                this.results = data || { products: [], hospitals: [], companies: [], users: [], needy: [], help_requests: [], blood: [], categories: [], entertainment: [] };
                            } catch (e) {
                                this.results = { products: [], hospitals: [], companies: [], users: [], needy: [], help_requests: [], blood: [], categories: [], entertainment: [] };
                            } finally {
                                this.loading = false;
                            }
                        }, 250);
                    });
                },
                clear() {
                    this.query = '';
                    this.open = false;
                    this.results = { products: [], hospitals: [], companies: [], users: [], needy: [], help_requests: [], blood: [], categories: [], entertainment: [] };
                }
            };
        };


        window.walletPinPrompt = function () {
            let currentForm = null;
            const overlay = document.getElementById('wallet-pin-overlay');
            const input = document.getElementById('wallet-pin-input');
            const error = document.getElementById('wallet-pin-error');
            const help = document.getElementById('wallet-pin-help');
            const attemptsEl = document.getElementById('wallet-pin-attempts');
            const cancel = document.getElementById('wallet-pin-cancel');
            const confirm = document.getElementById('wallet-pin-confirm');

            const open = (form) => {
                currentForm = form;
                if (input) input.value = '';
                if (error) error.textContent = '';
                if (help) help.classList.add('hidden');
                if (attemptsEl) {
                    const remaining = parseInt(attemptsEl.dataset.remaining || '3', 10);
                    attemptsEl.textContent = `Tentativas restantes: ${remaining}`;
                }
                if (overlay) overlay.classList.remove('hidden');
                if (input) input.focus();
            };

            const close = () => {
                if (overlay) overlay.classList.add('hidden');
                currentForm = null;
            };

            const submitPin = async () => {
                if (!currentForm || !input) return;
                const pin = (input.value || '').trim();
                if (!/^[0-9]{4,6}$/.test(pin)) {
                    if (error) error.textContent = 'Digite um PIN valido (4 a 6 digitos).';
                    return;
                }
                if (confirm) confirm.disabled = true;
                try {
                    const res = await fetch(`{{ route('wallet.pin.verify') }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ pin })
                    });

                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok) {
                        const hidden = currentForm.querySelector('input[name=\"wallet_pin\"]');
                        if (hidden) hidden.value = pin;
                        currentForm.submit();
                        close();
                        return;
                    }

                    if (data.logout) {
                        window.location.href = `{{ route('login') }}`;
                        return;
                    }

                    if (error) error.textContent = data.message || 'PIN invalido.';
                    if (help) {
                        const msg = String(data.message || '').toLowerCase();
                        if (msg.includes('pin nao configurado')) {
                            help.classList.remove('hidden');
                        } else {
                            help.classList.add('hidden');
                        }
                    }
                    if (attemptsEl && typeof data.remaining === 'number') {
                        attemptsEl.dataset.remaining = String(data.remaining);
                        attemptsEl.textContent = `Tentativas restantes: ${data.remaining}`;
                    }
                } catch (e) {
                    if (error) error.textContent = 'Nao foi possivel validar o PIN.';
                    if (help) help.classList.add('hidden');
                } finally {
                    if (confirm) confirm.disabled = false;
                }
            };

            if (confirm) {
                confirm.addEventListener('click', submitPin);
            }
            if (cancel) {
                cancel.addEventListener('click', close);
            }
            if (input) {
                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        submitPin();
                    }
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        close();
                    }
                });
            }

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('form');
                if (!form || !form.hasAttribute('data-wallet-form')) return;
                const always = form.hasAttribute('data-wallet-always');
                const methodName = form.dataset.walletMethodSelect;
                if (!always && methodName) {
                    const field = form.querySelector(`[name="${methodName}"]`);
                    if (field) {
                        let value = field.value;
                        if (field.type === 'radio') {
                            const checked = form.querySelector(`[name="${methodName}"]:checked`);
                            value = checked ? checked.value : '';
                        }
                        if (value !== 'facilita_wallet') {
                            return;
                        }
                    }
                }
                event.preventDefault();
                open(form);
            });
        };
    </script>
    @if (session('pin_required'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showToast) {
                    window.showToast('Defina o PIN da carteira na pagina da Carteira.', 'error');
                }
            });
        </script>
    @endif
    @if (session('pin_invalid'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showToast) {
                    window.showToast('PIN invalido. Tente novamente.', 'error');
                }
            });
        </script>
    @endif
    @if (session('wallet_pin_attempts'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const remaining = {{ max(0, 3 - (int) session('wallet_pin_attempts')) }};
                const el = document.getElementById('wallet-pin-attempts');
                if (el) {
                    el.dataset.remaining = String(remaining);
                    el.textContent = `Tentativas restantes: ${remaining}`;
                }
            });
        </script>
    @endif
    @if (session('cart_cleared'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                localStorage.setItem('cart_count', '0');
                if (window.Alpine && Alpine.store('cart')) {
                    Alpine.store('cart').count = 0;
                }
                window.dispatchEvent(new CustomEvent('cart:updated', { detail: { count: 0 } }));
            });
        </script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.initLocationPermissionFlow) {
                window.initLocationPermissionFlow();
            }
            if (window.walletPinPrompt) {
                window.walletPinPrompt();
            }
        });
    </script>
</head>
<body
    class="bg-gray-50 text-gray-800 antialiased dark:bg-slate-950 dark:text-slate-100"
    data-search-scope="global"
    data-location-endpoint="{{ route('location.update') }}"
    data-requires-location="{{ trim((string) $__env->yieldContent('requires_location')) === '1' ? '1' : '0' }}"
    data-csrf-token="{{ csrf_token() }}"
    x-data="{
        sidebarOpen: false,
        pageLoading: false,
        syncSidebarInert() {
            const sidebar = document.getElementById('app-sidebar');
            if (sidebar) {
                sidebar.inert = !window.matchMedia('(min-width: 1024px)').matches && !this.sidebarOpen;
            }
        },
        closeSidebar() {
            this.sidebarOpen = false;
            this.$nextTick(() => document.getElementById('mobile-menu-toggle')?.focus());
        },
        trapSidebarFocus(event) {
            if (!this.sidebarOpen || window.matchMedia('(min-width: 1024px)').matches) return;
            const sidebar = document.getElementById('app-sidebar');
            if (!sidebar) return;
            const focusable = Array.from(sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])'))
                .filter((element) => element.getClientRects().length > 0);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }"
    @resize.window="syncSidebarInert()"
    @keydown.escape.window="if (sidebarOpen) closeSidebar()"
    :class="{ 'overflow-hidden': sidebarOpen }"
    x-init="
        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form');
            if (!form) return;
            const action = form.getAttribute('action') || '';
            if (action.includes('/logout')) {
                pageLoading = true;
            }
        }, true);
    "
>
    <div
        x-show="pageLoading"
        x-cloak
        class="fixed inset-0 z-[120] bg-white/95 backdrop-blur-sm flex flex-col items-center justify-center dark:bg-slate-950/95"
    >
        <div class="text-center mb-6">
            <p class="text-4xl font-black tracking-wide text-brand">FACILITA</p>
            <p class="text-sm font-medium text-brand/90 mt-1">Agora tudo se tornou mais facil.</p>
        </div>
        <div class="w-16 h-16 rounded-full border-4 border-orange-200 border-t-brand animate-spin"></div>
    </div>

    <div id="toast-container" class="fixed top-20 right-6 z-[110] flex flex-col gap-2 pointer-events-none"></div>

    <div id="location-permission-modal" class="fixed inset-0 z-[115] hidden">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>
        <div class="relative h-full w-full flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-3xl border border-orange-100 bg-white shadow-2xl overflow-hidden">
                <div class="h-2 bg-brand"></div>
                <div id="location-state-intro" class="p-6 space-y-4">
                    <div class="w-14 h-14 rounded-2xl bg-orange-100 text-brand flex items-center justify-center">
                        <i data-lucide="map-pin" class="w-7 h-7"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-black text-gray-900">Ativar localizacao precisa</h3>
                        <p class="text-sm text-gray-600 mt-2">
                            Para mostrar empresas, farmacias, doacoes de sangue e servicos proximos, precisamos da sua localizacao em tempo real.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <button type="button" data-location-action="allow" class="px-4 py-2.5 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors">
                            Permitir localizacao
                        </button>
                        <button type="button" data-location-action="skip" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">
                            Pular
                        </button>
                    </div>
                </div>

                <div id="location-state-denied" class="hidden p-6 space-y-4">
                    <div class="w-14 h-14 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center">
                        <i data-lucide="map-pin-off" class="w-7 h-7"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-black text-gray-900">Localizacao nao permitida</h3>
                        <p class="text-sm text-gray-600 mt-2">
                            Recursos de proximidade ficam limitados sem permissao de GPS. Voce pode ativar a qualquer momento nas configuracoes.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <button type="button" data-location-action="settings" class="px-4 py-2.5 rounded-xl border border-brand text-brand text-sm font-bold hover:bg-orange-50 transition-colors">
                            Permitir nas configuracoes
                        </button>
                        <button type="button" data-location-action="continue-without" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">
                            Continuar sem localizacao
                        </button>
                    </div>
                    <button type="button" data-location-action="retry" class="w-full px-4 py-2.5 rounded-xl bg-gray-900 text-white text-sm font-semibold hover:bg-gray-800 transition-colors">
                        Tentar novamente
                    </button>
                </div>

                <div id="location-state-success" class="hidden p-6 space-y-4">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="navigation" class="w-7 h-7"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-black text-gray-900">Localizacao habilitada</h3>
                        <p class="text-sm text-gray-600 mt-2">
                            GPS ativo. Ja estamos a mostrar resultados proximos de voce.
                        </p>
                    </div>
                    <button type="button" data-location-action="close-success" class="w-full px-4 py-2.5 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors">
                        Ver resultados proximos
                    </button>
                </div>

                <div id="location-state-settings-guide" class="hidden p-6 space-y-4">
                    <div class="w-14 h-14 rounded-2xl bg-orange-100 text-brand flex items-center justify-center">
                        <i data-lucide="settings-2" class="w-7 h-7"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-black text-gray-900">Como permitir localizacao</h3>
                        <p class="text-sm text-gray-600 mt-2">
                            Siga os passos no seu navegador e volte para tentar novamente.
                        </p>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div class="rounded-2xl border border-gray-200 p-3">
                            <p class="text-sm font-bold text-gray-900">Chrome</p>
                            <ol class="mt-2 text-xs text-gray-600 space-y-1">
                                <li>1. Clique no cadeado ao lado da URL.</li>
                                <li>2. Abra "Definicoes do site".</li>
                                <li>3. Em "Localizacao", selecione "Permitir".</li>
                            </ol>
                        </div>
                        <div class="rounded-2xl border border-gray-200 p-3">
                            <p class="text-sm font-bold text-gray-900">Safari</p>
                            <ol class="mt-2 text-xs text-gray-600 space-y-1">
                                <li>1. Abra Configuracoes do Safari.</li>
                                <li>2. Entre em "Localizacao".</li>
                                <li>3. Defina este site/app como "Permitir".</li>
                            </ol>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <button type="button" data-location-action="back-denied" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-colors">
                            Voltar
                        </button>
                        <button type="button" data-location-action="retry" class="px-4 py-2.5 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors">
                            Tentar novamente
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $navWallet = auth()->user()->wallet;
        $navBalance = $navWallet->balance_available ?? 0;
    @endphp
    <div class="flex h-screen overflow-hidden" x-data="Object.assign(cartStore(), chatStore(), orderStore(), navbarSearch())" x-init="initCart(); initChat(); initOrders(); init();">
        <!-- Sidebar -->
        @include('components.sidebar')

        <!-- Main Content -->
        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden" :inert="sidebarOpen" :aria-hidden="sidebarOpen ? 'true' : 'false'">
            <!-- Navbar -->
            @include('components.navbar')

            <!-- Page Content -->
            <main id="app-main-content" class="w-full flex-grow p-4 pb-24 mt-16 sm:p-6 sm:pb-24 lg:mt-20 lg:pb-6">
                @include('components.email-verification-notice')
                @if (session('nif_notice'))
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        {{ session('nif_notice') }}
                    </div>
                @endif
                @if (auth()->check() && auth()->user()->canAccessCompanyArea() && empty(optional(auth()->user()->company)->nif) && empty(auth()->user()->nif))
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        O NIF e importante para a credibilidade da empresa. Atualize esse dado no seu perfil.
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <nav aria-label="Navegação principal mobile" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-red-100 bg-white/95 shadow-[0_-4px_18px_rgba(15,23,42,0.08)] backdrop-blur-sm lg:hidden dark:border-slate-800 dark:bg-slate-900/95" style="padding-bottom: env(safe-area-inset-bottom);">
        <a href="{{ route('home.index') }}" aria-current="{{ request()->routeIs('home.index') ? 'page' : 'false' }}" class="flex min-w-0 min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-slate-500 transition hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-red-500 {{ request()->routeIs('home.index') ? 'text-red-700 dark:text-red-300' : 'dark:text-slate-400' }}">
            <i data-lucide="house" class="h-5 w-5" aria-hidden="true"></i><span class="max-w-full truncate text-[10px] font-semibold">Início</span>
        </a>
        <a href="{{ route('companies.index') }}" aria-current="{{ request()->routeIs('companies.index', 'market.company.profile') ? 'page' : 'false' }}" class="flex min-w-0 min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-slate-500 transition hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-red-500 {{ request()->routeIs('companies.index', 'market.company.profile') ? 'text-red-700 dark:text-red-300' : 'dark:text-slate-400' }}">
            <i data-lucide="store" class="h-5 w-5" aria-hidden="true"></i><span class="max-w-full truncate text-[10px] font-semibold">Loja</span>
        </a>
        <a href="{{ route('needy.index') }}" aria-current="{{ request()->routeIs('needy.*') ? 'page' : 'false' }}" class="flex min-w-0 min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-slate-500 transition hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-red-500 {{ request()->routeIs('needy.*') ? 'text-red-700 dark:text-red-300' : 'dark:text-slate-400' }}">
            <i data-lucide="heart-handshake" class="h-5 w-5" aria-hidden="true"></i><span class="max-w-full truncate text-[10px] font-semibold">Ajuda</span>
        </a>
        <a href="{{ route('cart.index') }}" aria-current="{{ request()->routeIs('cart.*', 'pharmacy-cart.*') ? 'page' : 'false' }}" class="relative flex min-w-0 min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-slate-500 transition hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-red-500 {{ request()->routeIs('cart.*', 'pharmacy-cart.*') ? 'text-red-700 dark:text-red-300' : 'dark:text-slate-400' }}">
            <i data-lucide="shopping-cart" class="h-5 w-5" aria-hidden="true"></i><span class="max-w-full truncate text-[10px] font-semibold">Carrinho</span>
            <span x-show="$store.cart && Number($store.cart.count) > 0" x-text="Number($store.cart.count) > 99 ? '99+' : $store.cart.count" class="absolute right-2 top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white" aria-label="Itens no carrinho"></span>
        </a>
        <a href="{{ route('chat.index') }}" aria-current="{{ request()->routeIs('chat.*') ? 'page' : 'false' }}" class="relative flex min-w-0 min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-slate-500 transition hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-red-500 {{ request()->routeIs('chat.*') ? 'text-red-700 dark:text-red-300' : 'dark:text-slate-400' }}">
            <i data-lucide="message-square" class="h-5 w-5" aria-hidden="true"></i><span class="max-w-full truncate text-[10px] font-semibold">Chat</span>
            <span x-show="$store.chat && Number($store.chat.unread) > 0" x-text="Number($store.chat.unread) > 99 ? '99+' : $store.chat.unread" class="absolute right-2 top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white" aria-label="Mensagens por ler"></span>
        </a>
    </nav>

    <div id="wallet-pin-overlay" class="fixed inset-0 z-[120] hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-black/60 via-black/40 to-black/70 backdrop-blur-sm"></div>
        <div class="relative h-full w-full flex items-center justify-center p-4">
            <div class="relative w-full max-w-sm rounded-3xl shadow-2xl border border-orange-200/60 bg-white overflow-hidden">
                <div class="absolute -top-16 -right-10 h-40 w-40 rounded-full bg-orange-200/70 blur-2xl"></div>
                <div class="absolute -bottom-16 -left-10 h-40 w-40 rounded-full bg-brand/20 blur-3xl"></div>
                <div class="relative p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.3em] text-brand">Carteira Facilita</p>
                            <h3 class="text-2xl font-black text-gray-900 mt-2">Confirmar PIN</h3>
                        </div>
                        <button id="wallet-pin-cancel" type="button" class="text-xs font-semibold text-gray-500 hover:text-gray-700">Fechar</button>
                    </div>
                    <p class="text-sm text-gray-600 mt-3">Digite o PIN da carteira para concluir a transacao.</p>
                    <div class="mt-5">
                        <label class="text-xs font-semibold text-gray-500 uppercase tracking-widest">PIN da carteira</label>
                        <input
                            id="wallet-pin-input"
                            type="password"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            minlength="4"
                            maxlength="6"
                            placeholder="PIN (4-6 digitos)"
                            class="mt-2 w-full px-4 py-3 rounded-2xl border border-gray-200 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-brand"
                        >
                        <p id="wallet-pin-error" class="text-xs text-red-600 mt-2"></p>
                        <p id="wallet-pin-help" class="hidden text-xs text-gray-600 mt-1">
                            PIN nao configurado.
                            <a href="{{ route('wallet.index') }}" class="font-bold text-brand hover:underline">
                                Configurar agora na Carteira Facilita
                            </a>
                        </p>
                        <p id="wallet-pin-attempts" class="text-xs text-gray-500 mt-2" data-remaining="3">Tentativas restantes: 3</p>
                    </div>
                    <div class="mt-6 flex items-center justify-end gap-2">
                        <button id="wallet-pin-confirm" type="button" class="px-5 py-2.5 rounded-2xl bg-brand text-white text-sm font-bold hover:bg-orange-600 transition-colors shadow-lg shadow-orange-200/60">
                            Confirmar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
    @stack('scripts')
</body>
</html>

