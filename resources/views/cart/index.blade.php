@extends('layouts.app')

@section('title', 'Carrinho')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $defaultDeliveryMode = old('delivery_mode', !is_null($deliveryEstimate) ? 'delivery' : 'pickup');
        $initialDeliveryValue = $defaultDeliveryMode === 'delivery' ? ($deliveryEstimate ?? 0) : 0;
    @endphp

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Carrinho</h1>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Revise os seus produtos e medicamentos.</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase tracking-widest text-gray-400 dark:text-slate-500">Total de produtos genéricos</p>
                <p
                    class="text-2xl font-black text-brand"
                    data-cart-total
                    data-base-total="{{ number_format($total, 2, '.', '') }}"
                    data-delivery-estimate="{{ number_format($deliveryEstimate ?? 0, 2, '.', '') }}"
                >
                    AOA {{ number_format($total + $initialDeliveryValue, 2, ',', '.') }}
                </p>
                <p class="text-[11px] text-gray-500 dark:text-slate-400" data-delivery-note>
                    @if ($defaultDeliveryMode === 'delivery' && !is_null($deliveryEstimate))
                        Entrega estimada: AOA {{ number_format($deliveryEstimate, 2, ',', '.') }}
                    @elseif ($defaultDeliveryMode === 'delivery')
                        Entrega ainda nao calculada.
                    @else
                        Entrega nao incluida.
                    @endif
                </p>
            </div>
        </div>
    </section>

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm dark:bg-slate-900/80 dark:border-slate-700/70">
        <div class="space-y-4">
            @forelse ($items as $item)
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70" data-cart-item data-item-id="{{ $item->id }}" data-item-total="{{ $item->unit_price * $item->quantity }}">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-xl bg-gray-100 border border-gray-200 overflow-hidden dark:bg-slate-800 dark:border-slate-700">
                            @if ($item->product?->imageUrl())
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                            @endif
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $item->product?->name ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400">
                                {{ $item->product?->company?->company_name ?? 'Empresa' }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-slate-400">Qtd: <span data-item-qty>{{ $item->quantity }}</span></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-bold text-brand" data-item-total-text>
                            AOA {{ number_format($item->unit_price * $item->quantity, 2, ',', '.') }}
                        </span>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('cart.remove', $item) }}" onsubmit="event.preventDefault(); removeCartItem({{ $item->id }}, this); return false;">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-red-50 text-red-600 border border-red-100 hover:bg-red-100 transition-colors dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20">
                                    Remover
                                </button>
                            </form>
                            @if ($item->product?->company)
                                <form method="POST" action="{{ route('chat.start') }}">
                                    @csrf
                                    <input type="hidden" name="company_id" value="{{ $item->product->company->id }}">
                                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                        Conversar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                @if ($pharmacyItems->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-slate-400">Carrinho vazio, adicione para comprar.</p>
                @endif
            @endforelse
        </div>

        @if ($pharmacyItems->isNotEmpty())
            <div class="mt-8 border-t border-gray-200 pt-6 dark:border-slate-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-black text-gray-900 dark:text-white">Medicamentos de farmácias</h2>
                        <p class="mt-1 text-sm text-amber-700 dark:text-amber-300">O stock não fica reservado ao adicionar. A compra farmacêutica será finalizada numa etapa própria.</p>
                    </div>
                    <p class="text-sm font-bold text-emerald-800">Subtotal: AOA {{ number_format($pharmacyItems->sum(function ($item) { return (float) $item->unit_price * $item->quantity; }), 2, ',', '.') }}</p>
                </div>
                <div class="mt-4 space-y-3">
                    @foreach ($pharmacyItems as $pharmacyItem)
                        <div class="flex flex-col justify-between gap-3 rounded-2xl border border-emerald-100 p-4 dark:border-slate-700 sm:flex-row sm:items-center">
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white">{{ $pharmacyItem->offer?->medicine?->name ?? 'Medicamento indisponível' }}</p>
                                <p class="text-xs text-gray-500 dark:text-slate-400">{{ $pharmacyItem->offer?->pharmacy?->company?->company_name ?? 'Farmácia' }} · Quantidade: {{ $pharmacyItem->quantity }} · AOA {{ number_format((float) $pharmacyItem->unit_price, 2, ',', '.') }} cada</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-bold text-emerald-800">AOA {{ number_format((float) $pharmacyItem->unit_price * $pharmacyItem->quantity, 2, ',', '.') }}</span>
                                <form method="POST" action="{{ route('pharmacy-cart.remove', $pharmacyItem) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Remover</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($items->isNotEmpty())
        <form method="POST" action="{{ route('cart.checkout') }}" class="mt-6 flex flex-col gap-4" x-data="{ paymentMethod: 'express', deliveryMode: '{{ $defaultDeliveryMode }}', locationLoading: false, locationMessage: '', manualLocationOpen: false }" data-wallet-form data-wallet-method-select="payment_method" data-cart-delivery-estimate-url="{{ route('cart.delivery.estimate') }}" onsubmit="return validateCheckoutDeliveryLocation(event)">
            @csrf
            <input type="hidden" name="wallet_pin" value="">
            <input type="hidden" name="delivery_latitude" id="checkout_delivery_latitude" value="{{ old('delivery_latitude', auth()->user()->latitude) }}">
            <input type="hidden" name="delivery_longitude" id="checkout_delivery_longitude" value="{{ old('delivery_longitude', auth()->user()->longitude) }}">
            <input type="hidden" name="delivery_accuracy" id="checkout_delivery_accuracy" value="{{ old('delivery_accuracy', auth()->user()->location_accuracy) }}">

            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                        <input type="radio" name="payment_method" value="express" checked class="rounded border-gray-300 text-brand focus:ring-brand" x-model="paymentMethod">
                        Express
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                        <input type="radio" name="payment_method" value="facilita_wallet" class="rounded border-gray-300 text-brand focus:ring-brand" x-model="paymentMethod">
                        Carteira Facilita
                    </label>
                </div>
                <button type="submit" class="px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors">
                    Finalizar compra
                </button>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-sm font-semibold text-gray-900">Forma de recebimento</p>
                <div class="mt-2 flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="radio" name="delivery_mode" value="pickup" class="rounded border-gray-300 text-brand focus:ring-brand" x-model="deliveryMode" @change="refreshCartDeliveryEstimate()">
                        Vou levantar na loja
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="radio" name="delivery_mode" value="delivery" class="rounded border-gray-300 text-brand focus:ring-brand" x-model="deliveryMode" @change="refreshCartDeliveryEstimate()">
                        Quero entrega
                    </label>
                </div>
            </div>

            <div x-show="deliveryMode === 'delivery'" x-cloak class="rounded-2xl border border-orange-200 bg-orange-50 p-4">
                <p class="text-sm font-semibold text-orange-900">Localizacao de entrega</p>
                <p class="text-xs text-orange-800 mt-1">Para calcular o valor da entrega, precisamos da sua localizacao.</p>
                @if (!is_null($deliveryEstimate))
                    <p class="text-xs font-semibold text-orange-900 mt-2">
                        Estimativa atual da entrega: AOA {{ number_format($deliveryEstimate, 2, ',', '.') }}
                    </p>
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="
                            if (!navigator.geolocation) { locationMessage = 'Geolocalizacao nao suportada neste dispositivo.'; return; }
                            locationLoading = true;
                            locationMessage = '';
                            navigator.geolocation.getCurrentPosition(
                                (position) => {
                                    document.getElementById('checkout_delivery_latitude').value = String(position.coords.latitude);
                                    document.getElementById('checkout_delivery_longitude').value = String(position.coords.longitude);
                                    document.getElementById('checkout_delivery_accuracy').value = String(position.coords.accuracy || '');
                                    locationLoading = false;
                                    manualLocationOpen = false;
                                    locationMessage = 'Localizacao de entrega capturada.';
                                    refreshCartDeliveryEstimate();
                                },
                                () => {
                                    locationLoading = false;
                                    manualLocationOpen = true;
                                    locationMessage = 'Nao foi possivel capturar a localizacao. Use a localizacao do perfil ou preencha manualmente.';
                                },
                                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                            );
                        "
                        class="px-4 py-2 rounded-xl border border-brand text-brand text-sm font-bold hover:bg-orange-100 transition-colors"
                    >
                        <span x-text="locationLoading ? 'A obter localizacao...' : 'Usar localizacao atual'"></span>
                    </button>
                    @if (auth()->user()?->latitude !== null && auth()->user()?->longitude !== null)
                        <button
                            type="button"
                            @click="
                                document.getElementById('checkout_delivery_latitude').value = '{{ auth()->user()->latitude }}';
                                document.getElementById('checkout_delivery_longitude').value = '{{ auth()->user()->longitude }}';
                                document.getElementById('checkout_delivery_accuracy').value = '{{ auth()->user()->location_accuracy ?? '' }}';
                                manualLocationOpen = false;
                                locationMessage = 'Localizacao do perfil aplicada para entrega.';
                                refreshCartDeliveryEstimate();
                            "
                            class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors"
                        >
                            Usar localizacao do perfil
                        </button>
                    @endif
                    <button
                        type="button"
                        @click="manualLocationOpen = !manualLocationOpen"
                        class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors"
                    >
                        Inserir manualmente
                    </button>
                </div>
                <div x-show="manualLocationOpen" x-cloak class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Latitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            min="-90"
                            max="90"
                            :value="document.getElementById('checkout_delivery_latitude').value"
                            @input="document.getElementById('checkout_delivery_latitude').value = $event.target.value"
                            @change="refreshCartDeliveryEstimate()"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700 bg-white"
                            placeholder="-8.8383"
                        >
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Longitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            min="-180"
                            max="180"
                            :value="document.getElementById('checkout_delivery_longitude').value"
                            @input="document.getElementById('checkout_delivery_longitude').value = $event.target.value"
                            @change="refreshCartDeliveryEstimate()"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-700 bg-white"
                            placeholder="13.2344"
                        >
                    </div>
                </div>
                <p x-show="locationMessage" x-text="locationMessage" class="mt-2 text-xs text-gray-700"></p>
            </div>
        </form>
        @endif
    </section>
</div>
<script>
    function validateCheckoutDeliveryLocation(event) {
        const form = event.target;
        if (!form) return true;
        const selectedDeliveryMode = form.querySelector('input[name="delivery_mode"]:checked')?.value || 'pickup';
        if (selectedDeliveryMode !== 'delivery') {
            return true;
        }
        const lat = document.getElementById('checkout_delivery_latitude');
        const lng = document.getElementById('checkout_delivery_longitude');
        const acc = document.getElementById('checkout_delivery_accuracy');
        if (!lat || !lng) return true;

        if (form.dataset.deliveryReady === '1' || (lat.value && lng.value)) {
            form.dataset.deliveryReady = '1';
            return true;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        if (!navigator.geolocation) {
            if (window.showToast) {
                window.showToast('Nao foi possivel usar GPS. Use localizacao do perfil ou preencha manualmente.', 'error');
            }
            return false;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                lat.value = String(position.coords.latitude);
                lng.value = String(position.coords.longitude);
                if (acc) acc.value = String(position.coords.accuracy || '');
                form.dataset.deliveryReady = '1';
                form.requestSubmit();
            },
            () => {
                if (window.showToast) {
                    window.showToast('Nao foi possivel obter sua localizacao. Use localizacao do perfil ou preencha manualmente.', 'error');
                }
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
        );

        return false;
    }

    const cartUi = {
        refsLoaded: false,
        form: null,
        totalEl: null,
        noteEl: null,
        latEl: null,
        lngEl: null,
        lastEstimateKey: null,
        estimateController: null,
    };

    function getCartRefs() {
        if (cartUi.refsLoaded) {
            return cartUi;
        }
        cartUi.form = document.querySelector('form[action="{{ route('cart.checkout') }}"]');
        cartUi.totalEl = document.querySelector('[data-cart-total]');
        cartUi.noteEl = document.querySelector('[data-delivery-note]');
        cartUi.latEl = document.getElementById('checkout_delivery_latitude');
        cartUi.lngEl = document.getElementById('checkout_delivery_longitude');
        cartUi.refsLoaded = true;
        return cartUi;
    }

    function selectedDeliveryMode(formEl) {
        return formEl?.querySelector('input[name="delivery_mode"]:checked')?.value || 'pickup';
    }

    function formatAoa(value) {
        return `AOA ${Number(value || 0).toFixed(2).replace('.', ',')}`;
    }

    function renderCartHeaderTotal() {
        const { form, totalEl, noteEl } = getCartRefs();
        if (!totalEl) return;
        const base = parseFloat(totalEl.dataset.baseTotal || '0');
        const delivery = parseFloat(totalEl.dataset.deliveryEstimate || '0');
        const mode = selectedDeliveryMode(form);
        const finalTotal = mode === 'delivery' ? (base + delivery) : base;

        totalEl.textContent = formatAoa(finalTotal);
        if (!noteEl) return;
        if (mode !== 'delivery') {
            noteEl.textContent = 'Entrega nao incluida.';
            return;
        }
        if (delivery > 0) {
            noteEl.textContent = `Entrega estimada: ${formatAoa(delivery)}`;
            return;
        }
        noteEl.textContent = 'Entrega ainda nao calculada.';
    }

    async function refreshCartDeliveryEstimate() {
        const { form, totalEl, latEl, lngEl } = getCartRefs();
        if (!form || !totalEl) return;

        const mode = selectedDeliveryMode(form);
        if (mode !== 'delivery') {
            renderCartHeaderTotal();
            return;
        }

        const lat = latEl?.value || '';
        const lng = lngEl?.value || '';
        if (!lat || !lng) {
            totalEl.dataset.deliveryEstimate = '0.00';
            cartUi.lastEstimateKey = null;
            renderCartHeaderTotal();
            return;
        }

        const estimateKey = `${lat}|${lng}|${mode}`;
        if (cartUi.lastEstimateKey === estimateKey) {
            renderCartHeaderTotal();
            return;
        }

        if (cartUi.estimateController) {
            cartUi.estimateController.abort();
        }
        const controller = new AbortController();
        cartUi.estimateController = controller;

        try {
            const res = await fetch(form.dataset.cartDeliveryEstimateUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                signal: controller.signal,
                body: JSON.stringify({
                    delivery_latitude: lat,
                    delivery_longitude: lng
                })
            });
            const data = await res.json();
            if (!res.ok) {
                totalEl.dataset.deliveryEstimate = '0.00';
                cartUi.lastEstimateKey = null;
                renderCartHeaderTotal();
                return;
            }
            totalEl.dataset.deliveryEstimate = Number(data.fee || 0).toFixed(2);
            cartUi.lastEstimateKey = estimateKey;
            renderCartHeaderTotal();
        } catch (e) {
            if (e?.name === 'AbortError') {
                return;
            }
            totalEl.dataset.deliveryEstimate = '0.00';
            cartUi.lastEstimateKey = null;
            renderCartHeaderTotal();
        } finally {
            if (cartUi.estimateController === controller) {
                cartUi.estimateController = null;
            }
        }
    }

    function updateCartTotal(next) {
        const { totalEl } = getCartRefs();
        if (!totalEl) return;
        totalEl.dataset.baseTotal = Number(next || 0).toFixed(2);
        renderCartHeaderTotal();
        refreshCartDeliveryEstimate();
    }

    async function removeCartItem(itemId, form) {
        const row = document.querySelector(`[data-cart-item][data-item-id="${itemId}"]`);
        const total = row ? parseFloat(row.dataset.itemTotal || '0') : 0;
        const button = form.querySelector('button');
        if (button) button.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            if (!res.ok) throw new Error('Falha');
            const data = await res.json();
            if (data.item) {
                if (row) {
                    row.dataset.itemTotal = data.item.total.toFixed(2);
                    const qtyEl = row.querySelector('[data-item-qty]');
                    const totalEl = row.querySelector('[data-item-total-text]');
                    if (qtyEl) qtyEl.textContent = data.item.quantity;
                    if (totalEl) totalEl.textContent = `AOA ${data.item.total.toFixed(2).replace('.', ',')}`;
                }
            } else if (row) {
                row.remove();
            }
            if (typeof data.cart_total === 'number') {
                updateCartTotal(data.cart_total);
            } else {
                const currentBase = getCartRefs().totalEl?.dataset.baseTotal;
                updateCartTotal(Math.max(0, currentBase ? parseFloat(currentBase) - total : 0));
            }
            window.dispatchEvent(new CustomEvent('cart:updated', { detail: { count: data.count || 0 } }));
            window.showToast('Item removido do carrinho');
        } catch (e) {
            window.showToast('Nao foi possivel remover', 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderCartHeaderTotal();
        refreshCartDeliveryEstimate();
    });
</script>
@if ($items->isEmpty())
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
@endsection
