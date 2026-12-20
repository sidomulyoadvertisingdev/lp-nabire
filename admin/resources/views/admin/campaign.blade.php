@extends('admin.layout')
@section('title', $campaign->exists ? 'Edit halaman' : 'Buat halaman')
@section('main')
@php($draft = $campaign->draft)
<a href="{{ route('campaigns.index') }}">← Semua halaman</a>
<div class="heading">
    <h1>{{ $campaign->exists ? $campaign->name : 'Buat halaman' }}</h1>
    @if($campaign->exists)
        <div class="actions">
            <a class="button" href="{{ route('campaigns.preview', $campaign) }}" target="_blank" rel="noopener">Pratinjau draf</a>
            <form action="{{ route('campaigns.duplicate', $campaign) }}" method="post">@csrf<button>Duplikat</button></form>
            @if ($campaign->active)
                <form action="{{ route('campaigns.disable', $campaign) }}" method="post">@csrf<button>Nonaktifkan</button></form>
                <a class="button" href="{{ rtrim(config('landing.public_url'), '/') }}/lp/{{ $campaign->slug }}" target="_blank" rel="noopener">Lihat publik</a>
            @endif
            <form action="{{ route('campaigns.publish', $campaign) }}" method="post">@csrf<button>Terbitkan draf tersimpan</button></form>
        </div>
    @endif
</div>

<form class="stack" enctype="multipart/form-data" action="{{ $campaign->exists ? route('campaigns.update', $campaign) : route('campaigns.store') }}" method="post">
    @csrf
    @if ($campaign->exists) @method('PUT') @endif
    <section class="card">
        <h2>Identitas</h2>
        <div class="grid">
            <label>Nama internal <input name="name" required maxlength="150" value="{{ old('name', $campaign->name) }}"></label>
            <label>Slug URL <input name="slug" required maxlength="140" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug', $campaign->slug) }}" @readonly($campaign->published_at)></label>
            <label>Produk
                <select name="product_id">
                    <option value="">Tanpa produk katalog</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id', $campaign->product_id) == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Nama merek <input name="brand" maxlength="80" value="{{ old('brand', $draft['brand'] ?? '') }}" placeholder="Pakai pengaturan toko"></label>
            <label>Judul utama <input name="title" maxlength="160" value="{{ old('title', $draft['title'] ?? '') }}" placeholder="Pakai nama produk"></label>
            <label>Warna tema <input type="color" name="color" value="{{ old('color', $draft['color'] ?? '#315344') }}"></label>
        </div>
        <label>Subjudul <textarea name="subtitle" maxlength="1000" rows="3">{{ old('subtitle', $draft['subtitle'] ?? '') }}</textarea></label>
        <label>Pemberitahuan di halaman <input name="notice" maxlength="200" value="{{ old('notice', $draft['notice'] ?? '') }}"></label>
    </section>

    <section class="card">
        <h2>Produk dan WhatsApp</h2>
        <div class="grid">
            @foreach (['material' => 'Bahan', 'dimensions' => 'Ukuran', 'variants' => 'Varian', 'shipping' => 'Pengiriman', 'price' => 'Harga normal (Rp)', 'promo_price' => 'Harga promo (Rp)', 'whatsapp' => 'Nomor WhatsApp', 'cta_label' => 'Label tombol'] as $field => $label)
                <label>{{ $label }}
                    <input name="{{ $field }}" value="{{ old($field, $draft[$field] ?? '') }}"
                        @if(in_array($field, ['price', 'promo_price'])) type="number" min="0" max="999999999999" @elseif($field === 'whatsapp') type="tel" pattern="[1-9][0-9]{7,14}" placeholder="628123456789" @endif>
                </label>
            @endforeach
        </div>
        <label>Pesan awal WhatsApp <textarea name="message" maxlength="500" rows="2">{{ old('message', $draft['message'] ?? '') }}</textarea></label>
        <div class="grid">
            <label>Alamat khusus kampanye <textarea name="address" maxlength="500" rows="2" placeholder="Pakai alamat dari pengaturan toko">{{ old('address', $draft['address'] ?? '') }}</textarea></label>
            <label>Tautan peta khusus kampanye <input type="url" name="map_url" maxlength="1000" placeholder="Pakai tautan dari pengaturan toko" value="{{ old('map_url', $draft['map_url'] ?? '') }}"></label>
        </div>
        <fieldset class="block">
            <legend>Produk untuk blok katalog</legend>
            @forelse($products as $product)
                <label class="check">
                    <input type="checkbox" name="catalog_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, old('catalog_ids', $draft['catalog_ids'] ?? [])))>
                    {{ $product->name }}
                </label>
            @empty
                <p>Tambahkan produk dari menu Produk.</p>
            @endforelse
        </fieldset>
    </section>

    <section class="card">
        <h2>Foto</h2>
        <div class="grid">
            @foreach (['hero_image' => 'Foto utama', 'logo' => 'Logo halaman', 'share_image' => 'Gambar tautan dibagikan'] as $field => $label)
                <div>
                    <label>{{ $label }} <input type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp"></label>
                    @if (!empty($draft[$field]))
                        <img class="thumb" src="{{ \App\Support\LandingContent::imageUrl($draft[$field]) }}" alt="{{ $label }}">
                        <label class="check"><input type="checkbox" name="remove_{{ $field }}" value="1"> Hapus gambar ini</label>
                    @endif
                </div>
            @endforeach
        </div>
        <label>Tambahkan foto galeri (maksimal 8) <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp"></label>
        <div class="actions">
            @foreach ($draft['gallery'] ?? [] as $index => $photo)
                <div>
                    <img class="thumb" src="{{ \App\Support\LandingContent::imageUrl($photo) }}" alt="Foto galeri {{ $index + 1 }}">
                    <label class="check"><input type="checkbox" name="gallery_remove[]" value="{{ $index }}"> Hapus</label>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <h2>Blok halaman</h2>
        <div id="blocks" class="stack">
            @foreach (old('blocks', $draft['blocks'] ?? []) as $block)
                @include('admin.block', ['block' => $block, 'position' => $loop->index])
            @endforeach
        </div>
        <button type="button" id="add-block">Tambah blok</button>
        <template id="block-template">
            @include('admin.block', ['block' => ['type' => 'hero', 'enabled' => true], 'position' => 0])
        </template>
    </section>

    <section class="card">
        <h2>Pengaturan mesin pencari</h2>
        <label>Judul SEO <input name="seo_title" maxlength="160" value="{{ old('seo_title', $draft['seo_title'] ?? '') }}"></label>
        <label>Deskripsi SEO <textarea name="seo_description" maxlength="320" rows="2">{{ old('seo_description', $draft['seo_description'] ?? '') }}</textarea></label>
        <input type="hidden" name="indexable" value="0">
        <label class="check"><input type="checkbox" name="indexable" value="1" @checked(old('indexable', $draft['indexable'] ?? false))> Izinkan pengindeksan</label>
    </section>

    <div><button class="primary">Simpan draf</button></div>
</form>
<script src="{{ asset('blocks.js') }}" defer></script>
@endsection
