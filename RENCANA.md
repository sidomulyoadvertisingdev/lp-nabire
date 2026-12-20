# Rencana landing page iklan mebel

Lokasi proyek: `C:\laragon\www\landing-mebel`

Admin membuat satu landing page untuk setiap produk atau kampanye, misalnya `/lp/sofa-minimalis` dan `/lp/promo-meja-makan`. Setiap halaman punya URL, konten, tampilan, dan tombol WhatsApp sendiri. Admin dapat membuat, mengubah, dan menerbitkan halaman dari panel tanpa mengedit kode atau menjalankan build ulang.

## Arsitektur

- **Laravel 13 + Livewire** untuk panel `/admin`, login, pengelolaan konten, penyimpanan gambar, dan API konten. PHP 8.3.30 sudah tersedia di Laragon dan memenuhi syarat minimum Laravel 13. Composer juga tersedia di Laragon. [Dokumentasi Laravel](https://laravel.com/docs/13.x/deployment) · [Starter kit Livewire](https://laravel.com/docs/13.x/starter-kits)
- **MySQL** sebagai sumber data. Laravel menyimpan konfigurasi toko, produk, halaman, versi konten, dan blok halaman. Harga rupiah disimpan sebagai bilangan bulat. Media disimpan melalui Laravel Storage dan disajikan lewat URL publik.
- **Rust + Axum + Askama** untuk merender HTML halaman publik dari API Laravel. Rust membaca versi terbit berdasarkan slug. Laravel tetap mengendalikan aturan publikasi. Cargo belum terdeteksi di PATH atau folder instalasi standar pengguna. [Axum](https://docs.rs/axum/latest/axum/) · [Askama](https://docs.rs/askama/latest/askama/)
- **Laragon** menjalankan Laravel dan MySQL. Untuk pengujian lokal, misalnya Laravel di `landing-mebel.test` dan Rust di `localhost:3000`. Di produksi, web server dapat meneruskan `/lp/*` ke proses Rust dan `/admin/*` ke Laravel. Istilah cPanel di sini diartikan sebagai panel admin aplikasi. Jika hosting produksi memakai cPanel, konfirmasi dukungan proses Rust dan reverse proxy ke penyedia sebelum memilih skema deploy.

## Yang bisa diatur dari panel admin

| Bagian | Pengaturan |
| --- | --- |
| Identitas halaman | Nama internal, slug unik, dan status draf, terbit, atau nonaktif |
| Tampilan per halaman | Logo, warna tema, gambar utama, judul, dan subjudul |
| Produk dan promo | Foto, deskripsi, bahan, ukuran, varian, harga normal, harga promo, dan informasi pengiriman |
| Blok konten | Tambah blok yang tersedia, atur urutan, sembunyikan, atau hapus. Jenis awal meliputi hero, galeri, spesifikasi, promo, testimoni, FAQ, dan CTA |
| Tombol WhatsApp | Label, nomor tujuan, dan pesan awal per halaman. Nomor toko menjadi nilai bawaan yang bisa diubah di pengaturan |
| Metadata iklan | Judul SEO, deskripsi, gambar saat dibagikan, dan opsi pengindeksan per halaman |

Produk dapat dipakai pada beberapa halaman. Admin dapat mengganti teks promo atau harga pada satu halaman kampanye. Saat publikasi, Laravel menyimpan salinan konten yang sudah disetujui, termasuk data produk dan pengaturan yang dipakai, sehingga edit katalog atau draf tidak mengubah iklan yang sedang tayang sebelum admin menerbitkan ulang. Unggahan baru menghasilkan URL baru agar foto pada versi yang sedang tayang tetap stabil. Gunakan formulir terstruktur dan pilihan blok untuk pengaturan tampilan.

## Alur admin dan publikasi

1. Admin masuk, pilih produk, lalu buat draf atau duplikat halaman kampanye yang sudah ada.
2. Admin memilih blok, mengunggah foto, mengatur penawaran serta tombol WhatsApp, dan melihat pratinjau desktop atau ponsel. Pratinjau memakai renderer yang sama dengan halaman publik dan aksesnya dilindungi.
3. Saat admin menekan **Terbitkan**, Laravel memvalidasi konten dan menetapkan revisi aktif dalam satu transaksi. Rust mengambil versi aktif pada permintaan berikutnya. Gunakan pengambilan langsung dari API untuk versi awal agar hasil terbit dan penonaktifan langsung terlihat.
4. Slug draf atau halaman nonaktif menampilkan 404 untuk publik. Slug halaman yang sudah terbit dipertahankan agar tautan iklan tetap bekerja. Jika API gagal, tampilkan 503 agar gangguan sementara dapat dibedakan dari halaman yang memang tidak tersedia.

## Tahapan pengerjaan

1. **Fondasi lokal.** Siapkan `admin/` untuk Laravel, `landing/` untuk Rust, koneksi MySQL, dan akun admin dengan registrasi publik dinonaktifkan.
2. **Editor dan publikasi.** Buat pengelolaan produk dan media, editor blok per halaman, duplikasi kampanye, pratinjau, serta alur draf dan terbit. Validasi slug, URL, nomor WhatsApp, harga, serta tipe dan ukuran file.
3. **Halaman publik.** Buat API konten, renderer Rust yang responsif, metadata, dan tombol WhatsApp. Optimalkan gambar utama untuk ponsel dan tunda pemuatan foto galeri yang berada di bawah layar.
4. **Pengujian.** Gunakan dua kampanye contoh. Verifikasi alur admin ke halaman publik, perbedaan konten antarkampanye, perlindungan pratinjau dan draf, serta tujuan WhatsApp di perangkat seluler.

## Kriteria selesai versi awal

- Dari satu panel, admin dapat membuat dua halaman dengan URL, foto, harga promo, urutan blok, dan tujuan WhatsApp yang berbeda.
- Perubahan yang masih berupa draf tidak muncul di publik. Setelah ditayangkan, perubahan terlihat pada URL yang sama tanpa perubahan kode atau build ulang.
- Duplikasi memiliki slug sendiri dan dimulai sebagai draf. Halaman yang dinonaktifkan berhenti tampil untuk publik.
- Landing page dapat digunakan dari ponsel, tombol membuka WhatsApp dengan pesan yang sesuai, dan pengguna tanpa akun admin tidak dapat mengakses editor.

Tahap awal berfokus pada konversi lewat WhatsApp. Integrasi Meta Pixel, Google Ads, atau pengukuran konversi dapat ditentukan setelah akun iklan dan kebutuhan pelacakan tersedia.

