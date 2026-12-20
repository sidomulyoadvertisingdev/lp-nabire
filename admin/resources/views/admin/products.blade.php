@extends('admin.layout')
@section('title', 'Produk')
@section('main')
<div class="heading"><h1>Katalog produk</h1><a class="button" href="{{ route('products.index') }}">Produk baru</a></div>
<div class="grid">
    <section class="card">
        <h2>Produk tersimpan</h2>
        <ul>@forelse($products as $item)<li><a href="{{ route('products.edit', $item) }}">{{ $item->name }}</a></li>@empty <li>Belum ada produk.</li> @endforelse</ul>
        {{ $products->links('admin.pagination') }}
    </section>
    <section class="card">
        <h2>{{ $product->exists ? 'Edit produk' : 'Tambah produk' }}</h2>
        <form class="stack" method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
            @csrf
            @if($product->exists) @method('PUT') @endif
            <label>Nama produk <input name="name" required maxlength="150" value="{{ old('name', $product->name) }}"></label>
            <label>Deskripsi <textarea name="description" maxlength="1000" rows="3">{{ old('description', $product->details['description'] ?? '') }}</textarea></label>
            @foreach(['material' => 'Bahan', 'dimensions' => 'Ukuran', 'variants' => 'Varian', 'shipping' => 'Pengiriman', 'price' => 'Harga (Rp)'] as $field => $label)
                <label>{{ $label }} <input name="{{ $field }}" value="{{ old($field, $product->details[$field] ?? '') }}" @if($field === 'price') type="number" min="0" max="999999999999" @else maxlength="160" @endif></label>
            @endforeach
            <label>Foto produk <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
            @if(!empty($product->details['image']))
                <img class="thumb" src="{{ \App\Support\LandingContent::imageUrl($product->details['image']) }}" alt="Foto produk">
            @endif
            <button class="primary">Simpan produk</button>
        </form>
    </section>
</div>
@endsection
