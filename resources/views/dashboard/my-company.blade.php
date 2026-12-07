@extends('layouts.app')

@section('title', 'Minha Empresa')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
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

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900">Minha Empresa</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie dados comerciais, localização e credibilidade.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-lg text-xs font-bold {{ $company->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    Status: {{ strtoupper($company->status) }}
                </span>
                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-orange-50 text-brand border border-orange-200">
                    Plano: {{ strtoupper($company->plan) }}
                </span>
                <a href="{{ route('my-company.products.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-brand text-white hover:bg-orange-600">
                    Gerir Produtos
                </a>
            </div>
        </div>

        <div class="mt-5 flex items-center gap-4">
            <div class="w-20 h-20 rounded-2xl overflow-hidden border border-gray-200 bg-gray-100">
                @if ($company->logo)
                    <img src="{{ $company->logo }}" alt="{{ $company->company_name }}" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                        <i data-lucide="image" class="w-6 h-6"></i>
                    </div>
                @endif
            </div>
            @if ($company->isVerified())
                <div class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-semibold">
                    Empresa Verificada
                </div>
            @endif
        </div>
    </section>

    <form method="POST" action="{{ route('my-company.update') }}" enctype="multipart/form-data" class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm space-y-6">
        @csrf
        @method('PUT')

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nome da empresa</label>
                <input type="text" name="company_name" value="{{ old('company_name', $company->company_name) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">NIF</label>
                <input type="text" name="nif" value="{{ old('nif', $company->nif) }}" inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand" placeholder="Apenas numeros">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Categoria</label>
                <select name="company_category_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                    <option value="">Selecione...</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) old('company_category_id', $company->company_category_id) === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Subcategoria</label>
                <select name="company_subcategory_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
                    <option value="">Selecione...</option>
                    @foreach ($subcategories as $subcategory)
                        <option value="{{ $subcategory->id }}" {{ (string) old('company_subcategory_id', $company->company_subcategory_id) === (string) $subcategory->id ? 'selected' : '' }}>
                            {{ $subcategory->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Telefone comercial</label>
                <input type="text" name="business_phone" value="{{ old('business_phone', $company->business_phone) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Email comercial</label>
                <input type="email" name="business_email" value="{{ old('business_email', $company->business_email) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Provincia</label>
                <input type="text" name="province" value="{{ old('province', $company->province) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Municipio</label>
                <input type="text" name="municipality" value="{{ old('municipality', $company->municipality) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Endereco</label>
            <input type="text" name="address" value="{{ old('address', $company->address) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Latitude</label>
                <input type="text" name="latitude" value="{{ old('latitude', $company->latitude) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Longitude</label>
                <input type="text" name="longitude" value="{{ old('longitude', $company->longitude) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Horario de abertura</label>
                <input type="time" name="opening_time" value="{{ old('opening_time', $company->opening_time) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Horario de fechamento</label>
                <input type="time" name="closing_time" value="{{ old('closing_time', $company->closing_time) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Descricao</label>
            <textarea name="description" rows="4" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">{{ old('description', $company->description) }}</textarea>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Foto de perfil por link (URL)</label>
                <input type="url" name="logo_url" value="{{ old('logo_url', $company->logo) }}" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-brand focus:border-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Ou carregar foto da maquina</label>
                <input type="file" name="logo_file" accept="image/*" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-brand focus:border-brand">
            </div>
        </div>

        <div class="space-y-3">
            <label class="block text-sm font-medium text-gray-700">Galeria de fotos da empresa</label>
            <input type="file" name="gallery_files[]" accept="image/*" multiple class="block w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-brand focus:border-brand">

            <div class="grid md:grid-cols-3 gap-3">
                @forelse ($galleryPhotos as $photo)
                    <label class="rounded-xl border border-gray-200 p-2 bg-white">
                        <img src="{{ $photo->image }}" alt="Galeria" loading="lazy" decoding="async" class="w-full h-28 object-cover rounded-lg">
                        <span class="mt-2 flex items-center gap-2 text-xs text-red-600">
                            <input type="checkbox" name="remove_gallery[]" value="{{ $photo->id }}" class="rounded border-gray-300">
                            Remover
                        </span>
                    </label>
                @empty
                    <p class="text-sm text-gray-500">Sem fotos na galeria ainda.</p>
                @endforelse
            </div>
        </div>

        <div>
            <button type="submit" class="px-6 py-3 rounded-xl bg-brand text-white font-bold hover:bg-orange-600 transition-colors">
                Salvar dados da empresa
            </button>
        </div>
    </form>

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-900">Produtos da Loja</h2>
            <a href="{{ route('my-company.products.index') }}" class="px-4 py-2 rounded-xl bg-brand text-white text-sm font-bold hover:bg-orange-600">
                Gerir Produtos
            </a>
        </div>
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($recentProducts as $product)
                <div class="rounded-2xl border border-gray-100 overflow-hidden bg-white">
                    <div class="h-28 bg-gray-100">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        @endif
                    </div>
                    <div class="p-3">
                        <p class="text-sm font-bold text-gray-900">{{ $product->name }}</p>
                        <p class="text-xs text-gray-500 mt-1">AOA {{ number_format($product->price, 2, ',', '.') }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Ainda sem produtos cadastrados.</p>
            @endforelse
        </div>
    </section>

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-900">Negociacoes pendentes</h2>
            <span class="text-xs font-semibold text-gray-500">{{ $pendingOffers->count() }} aguardando resposta</span>
        </div>
        <div class="space-y-3">
            @forelse ($pendingOffers as $offer)
                <div class="rounded-2xl border border-gray-100 p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-sm font-bold text-gray-900">{{ $offer->product?->name ?? 'Produto' }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Comprador: {{ $offer->buyer?->name ?? 'Usuario' }} • Oferta: AOA {{ number_format($offer->offered_price, 2, ',', '.') }}
                        </p>
                        @if ($offer->note)
                            <p class="text-xs text-gray-500 mt-1">Nota: {{ $offer->note }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('offers.accept', $offer) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">
                                Aceitar
                            </button>
                        </form>
                        <form method="POST" action="{{ route('offers.reject', $offer) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-xs font-bold border border-red-100 hover:bg-red-100">
                                Recusar
                            </button>
                        </form>
                        <form method="POST" action="{{ route('chat.start') }}">
                            @csrf
                            <input type="hidden" name="company_id" value="{{ $company->id }}">
                            <input type="hidden" name="buyer_user_id" value="{{ $offer->buyer_user_id }}">
                            <button type="submit" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                Conversar
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Sem negociacoes pendentes.</p>
            @endforelse
        </div>
    </section>

    <section class="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-900">Compras pendentes</h2>
            <span class="text-xs font-semibold text-gray-500">{{ $pendingOrders->count() }} aguardando confirmacao</span>
        </div>
        <div class="space-y-3">
            @forelse ($pendingOrders as $order)
                <div class="rounded-2xl border border-gray-100 p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-sm font-bold text-gray-900">Pedido #{{ $order->id }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Comprador: {{ $order->buyer?->name ?? 'Usuario' }} • Total: AOA {{ number_format($order->total, 2, ',', '.') }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Metodo: {{ $order->payment_method ?? 'Express' }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('orders.confirm', $order) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-brand text-white text-xs font-bold hover:bg-orange-600">
                                Confirmar pagamento
                            </button>
                        </form>
                        <form method="POST" action="{{ route('orders.reject', $order) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-xs font-bold border border-red-100 hover:bg-red-100">
                                Recusar
                            </button>
                        </form>
                        <form method="POST" action="{{ route('chat.start') }}">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <button type="submit" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                Conversar
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Sem compras pendentes.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
