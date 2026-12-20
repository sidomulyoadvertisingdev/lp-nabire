@extends('admin.layout')
@section('title', 'Analisis Iklan')
@section('main')
@php
    $today = now('Asia/Jayapura')->toDateString();
    $money = fn ($amount) => $amount === null ? '—' : 'Rp'.number_format((float) $amount, 0, ',', '.');
    $statuses = ['new' => 'Baru', 'follow_up' => 'Ditindaklanjuti', 'sold' => 'Terjual'];
    $positions = ['header' => 'Header', 'hero' => 'Bagian utama', 'product' => 'Kartu produk', 'contact' => 'Bagian kontak', 'mobile' => 'Tombol tetap di ponsel'];
@endphp
<h1>Analisis Iklan</h1>
<div class="stack">
    <form class="card stack" method="get" action="{{ route('analytics.index') }}">
        <div class="grid">
            <label>Dari <input type="date" name="from" value="{{ $filters['from'] }}" required></label>
            <label>Sampai <input type="date" name="to" value="{{ $filters['to'] }}" required></label>
            <label>Landing page <select name="campaign_id">
                <option value="">Semua halaman</option>
                @foreach ($campaigns as $campaign)
                    <option value="{{ $campaign->id }}" @selected(($filters['campaign_id'] ?? null) == $campaign->id)>{{ $campaign->name }}</option>
                @endforeach
            </select></label>
            <label>Sumber UTM <input name="utm_source" maxlength="100" value="{{ $filters['utm_source'] ?? '' }}"></label>
            <label>Kampanye UTM <input name="utm_campaign" maxlength="100" value="{{ $filters['utm_campaign'] ?? '' }}"></label>
        </div>
        <div><button class="primary">Terapkan filter</button></div>
    </form>

    <section aria-label="Ringkasan iklan" class="grid analytics-metrics">
        @foreach ([
            'Sesi landing page' => $sessions,
            'Sesi klik WhatsApp' => $clicks,
            'Rasio klik' => $sessions ? number_format(100 * $clicks / $sessions, 1, ',', '.').'%' : '—',
            'Chat tercatat' => $chats,
            'Pesanan terjual' => $orders,
            'Omzet tercatat' => $money($revenue),
            'Biaya tercatat' => $money($cost),
            'Biaya per chat iklan' => $money($costPerChat),
            'Biaya per pesanan iklan' => $money($costPerOrder),
        ] as $label => $value)
            <div class="card"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
        @endforeach
    </section>
    <p class="analytics-note">Periode WIT. Sesi dan klik mengikuti tanggal kunjungan. Chat dan omzet mengikuti tanggal chat diterima. Biaya mengikuti tanggal pengeluaran.</p>
    <p class="analytics-note">Biaya per chat dan pesanan memakai biaya dengan sumber UTM serta hasil yang cocok dengan halaman, sumber, dan kampanye UTM pada periode terpilih.</p>

    <section class="card">
        <h2>Performa sumber iklan</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Landing page</th><th>Sumber</th><th>Medium</th><th>Kampanye</th><th>Materi</th><th>Sesi</th><th>Sesi klik</th></tr></thead>
                <tbody>
                    @forelse ($sources as $source)
                        <tr><td>{{ $source->name }}</td><td>{{ $source->utm_source ?: 'Tanpa UTM' }}</td><td>{{ $source->utm_medium ?: '—' }}</td><td>{{ $source->utm_campaign ?: '—' }}</td><td>{{ $source->utm_content ?: '—' }}</td><td>{{ $source->sessions }}</td><td>{{ $source->clicks }}</td></tr>
                    @empty
                        <tr><td colspan="7">Belum ada kunjungan dalam periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $sources->links('admin.pagination') }}
    </section>

    <section class="card">
        <h2>Tombol WhatsApp yang paling sering diklik</h2>
        <p>Setiap sesi dihitung berdasarkan tombol yang pertama kali diklik.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Posisi</th><th>Produk</th><th>Sesi klik</th></tr></thead>
                <tbody>
                    @forelse ($buttons as $button)
                        <tr><td>{{ $positions[$button->position] ?? '—' }}</td><td>{{ $button->product ?: '—' }}</td><td>{{ $button->clicks }}</td></tr>
                    @empty
                        <tr><td colspan="3">Belum ada klik WhatsApp dalam periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Pembuat tautan UTM</h2>
        <form id="utm-builder" class="stack">
            <div class="grid">
                <label>Landing page <select name="destination" required>
                    <option value="">Pilih halaman aktif</option>
                    @foreach ($campaigns->where('active', true) as $campaign)
                        <option value="{{ rtrim(config('landing.public_url'), '/') }}/lp/{{ $campaign->slug }}">{{ $campaign->name }}</option>
                    @endforeach
                </select></label>
                <label>Sumber <input name="utm_source" maxlength="100" placeholder="facebook" required></label>
                <label>Medium <input name="utm_medium" maxlength="100" value="paid_social" required></label>
                <label>Kampanye <input name="utm_campaign" maxlength="100" placeholder="promo-sofa" required></label>
                <label>Materi iklan <input name="utm_content" maxlength="100" placeholder="video-ruang-tamu"></label>
            </div>
            <label>Tautan iklan <input name="result" readonly></label>
            <div><button class="primary">Buat tautan</button></div>
        </form>
    </section>

    <div class="grid">
        <section class="card">
            <h2>Catat chat WhatsApp</h2>
            <form method="post" action="{{ route('analytics.leads.store') }}" class="stack">
                @csrf
                <label>Kode referensi dari pesan <input name="reference" maxlength="36" value="{{ old('reference') }}" placeholder="Salin kode setelah Ref:"></label>
                <label>Landing page jika tanpa kode <select name="campaign_id">
                    <option value="">Pilih halaman</option>
                    @foreach ($campaigns as $campaign)
                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                    @endforeach
                </select></label>
                <label>Tanggal chat <input type="date" name="received_on" value="{{ old('received_on', $today) }}" required></label>
                <label>Status <select name="status">@foreach ($statuses as $key => $status)<option value="{{ $key }}">{{ $status }}</option>@endforeach</select></label>
                <label>Nilai pesanan terjual (Rp) <input type="number" name="amount" min="0" max="999999999999" value="{{ old('amount') }}"></label>
                <div><button class="primary">Simpan chat</button></div>
            </form>
        </section>

        <section class="card">
            <h2>Catat biaya iklan</h2>
            <form method="post" action="{{ route('analytics.costs.store') }}" class="stack">
                @csrf
                <label>Landing page <select name="campaign_id" required>
                    <option value="">Pilih halaman</option>
                    @foreach ($campaigns as $campaign)
                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                    @endforeach
                </select></label>
                <label>Tanggal biaya <input type="date" name="spent_on" value="{{ old('spent_on', $today) }}" required></label>
                <label>Sumber UTM <input name="utm_source" maxlength="100" value="{{ old('utm_source') }}"></label>
                <label>Kampanye UTM <input name="utm_campaign" maxlength="100" value="{{ old('utm_campaign') }}"></label>
                <label>Biaya total untuk tanggal ini (Rp) <input type="number" name="amount" min="0" max="999999999999" required></label>
                <div><button class="primary">Simpan total biaya</button></div>
            </form>
        </section>
    </div>

    <section class="card">
        <h2>Chat dan pesanan</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Landing page dan referensi</th><th>Perbarui chat</th></tr></thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr>
                            <td>{{ $lead->name }}<br><small>{{ $lead->reference ?: 'Tanpa referensi' }}</small>
                                @if ($lead->product)<br><small>{{ $lead->product }}</small>@endif
                            </td>
                            <td><form method="post" action="{{ route('analytics.leads.update', $lead->id) }}" class="analytics-lead">
                                @csrf
                                @method('PUT')
                                <label>Tanggal <input type="date" name="received_on" value="{{ $lead->received_on }}" required></label>
                                <label>Status <select name="status">
                                    @foreach ($statuses as $key => $status)
                                        <option value="{{ $key }}" @selected($lead->status === $key)>{{ $status }}</option>
                                    @endforeach
                                </select></label>
                                <label>Nilai (Rp) <input type="number" min="0" max="999999999999" name="amount" value="{{ $lead->amount }}"></label>
                                <button type="submit">Simpan</button>
                            </form></td>
                        </tr>
                    @empty
                        <tr><td colspan="2">Belum ada chat tercatat dalam periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $leads->links('admin.pagination') }}
    </section>
</div>
<script src="{{ asset('analytics-admin.js') }}" defer></script>
@endsection
