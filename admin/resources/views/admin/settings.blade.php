@extends('admin.layout')
@section('title', 'Pengaturan')
@section('main')
<h1>Pengaturan toko</h1>
<form class="card stack" method="post" enctype="multipart/form-data" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')
    <label>Nama toko <input name="brand" required maxlength="80" value="{{ old('brand', $settings['brand'] ?? config('landing.brand')) }}"></label>
    <label>Nomor WhatsApp utama <input type="tel" name="whatsapp" pattern="[1-9][0-9]{7,14}" placeholder="628123456789" value="{{ old('whatsapp', $settings['whatsapp'] ?? '') }}"></label>
    <label>Alamat lengkap toko <textarea name="address" maxlength="500" rows="3">{{ old('address', $settings['address'] ?? '') }}</textarea></label>
    <label>Tautan peta <input type="url" name="map_url" maxlength="1000" placeholder="https://maps.app.goo.gl/…" value="{{ old('map_url', $settings['map_url'] ?? '') }}"></label>
    <label>Logo utama <input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
    @if(!empty($settings['logo']))
        <img class="logo-preview" src="{{ \App\Support\LandingContent::imageUrl($settings['logo']) }}" alt="Logo toko">
    @endif
    <div><button class="primary">Simpan pengaturan</button></div>
</form>
@endsection
