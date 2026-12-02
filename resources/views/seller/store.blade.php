@extends('layouts.seller')

@section('title', 'Pengaturan Toko — Menu Seller AY SHOP')
@section('header', 'Pengaturan Toko')

@section('content')
    <div class="max-w-2xl bg-white border border-stone-200 rounded-2xl p-6 sm:p-8">
        <form action="{{ route('seller.store.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Nama Toko</label>
                <input type="text" name="store_name" value="{{ old('store_name', $seller->store_name) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-zinc-900">
                @error('store_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Kota Asal</label>
                    <input type="text" name="city" value="{{ old('city', $seller->city) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-zinc-900">
                    @error('city') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1.5">No. WhatsApp / Telepon Toko</label>
                    <input type="text" name="phone" value="{{ old('phone', $seller->phone) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-zinc-900">
                    @error('phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Deskripsi Toko</label>
                <textarea name="description" rows="4"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-zinc-900">{{ old('description', $seller->description) }}</textarea>
            </div>

            <button type="submit" class="px-6 py-3 rounded-full bg-zinc-900 text-white text-sm font-semibold hover:bg-zinc-800 transition cursor-pointer">
                Simpan Pengaturan Toko
            </button>
        </form>
    </div>

    <section class="max-w-2xl mt-6 bg-white border border-stone-200 rounded-2xl p-6 sm:p-8">
        <h2 class="font-bold text-zinc-900">API Read Toko</h2>
        <p class="text-sm text-zinc-600 mt-2">Buat Bearer token untuk membaca profil, produk, dan pesanan toko ini. Token lama akan dicabut saat token baru dibuat.</p>

        @if(session('newApiToken'))
            <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-4">
                <p class="text-xs font-semibold text-amber-900 mb-2">Salin token sekarang. Token lengkap tidak akan ditampilkan lagi.</p>
                <code class="block text-xs break-all select-all text-zinc-900">{{ session('newApiToken') }}</code>
            </div>
        @endif

        <div class="mt-4 flex flex-wrap gap-3">
            <form action="{{ route('seller.store.api-token.create') }}" method="POST">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-full bg-zinc-900 text-white text-sm font-semibold hover:bg-zinc-800 cursor-pointer">
                    {{ $storeApiToken ? 'Buat Ulang Token' : 'Buat Bearer Token' }}
                </button>
            </form>
            @if($storeApiToken)
                <form action="{{ route('seller.store.api-token.revoke') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-full border border-rose-300 text-rose-700 text-sm font-semibold hover:bg-rose-50 cursor-pointer">Cabut Token</button>
                </form>
            @endif
        </div>
        <p class="text-xs text-zinc-500 mt-3">Status: {{ $storeApiToken ? 'token aktif' : 'belum ada token aktif' }}</p>

        <div class="mt-6 border-t border-stone-100 pt-5 space-y-3 text-sm">
            <p class="font-semibold text-zinc-800">Endpoint (GET)</p>
            <code class="block text-xs break-all">{{ url('/api/store') }}</code>
            <code class="block text-xs break-all">{{ url('/api/store/products') }}</code>
            <code class="block text-xs break-all">{{ url('/api/store/orders') }}</code>
            <p class="text-xs text-zinc-500">Kirim header <code>Authorization: Bearer TOKEN_ANDA</code>. Produk bisa difilter dengan <code>?q=nama</code>, pesanan dengan <code>?status=pending</code>.</p>
        </div>
    </section>
@endsection

