@extends('admin.layout')
@section('title', 'Kampanye')
@section('main')
<div class="heading">
    <h1>Landing page</h1>
    <a class="button primary" href="{{ route('campaigns.create') }}">Buat halaman</a>
</div>
<div class="card table-wrap">
<table>
    <thead><tr><th>Nama</th><th>URL</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($campaigns as $campaign)
        <tr>
            <td><strong>{{ $campaign->name }}</strong></td>
            <td>@if ($campaign->active)<a href="{{ rtrim(config('landing.public_url'), '/') }}/lp/{{ $campaign->slug }}" target="_blank" rel="noopener">/lp/{{ $campaign->slug }}</a>@else /lp/{{ $campaign->slug }} @endif</td>
            <td><span class="pill">{{ $campaign->active ? 'Terbit' : ($campaign->published_at ? 'Nonaktif' : 'Draf') }}</span></td>
            <td><a href="{{ route('campaigns.edit', $campaign) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="4">Belum ada halaman. Buat halaman untuk memulai kampanye.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $campaigns->links('admin.pagination') }}
</div>
@endsection
