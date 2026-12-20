# Mabel Furniture Nabire

Landing page iklan mebel dengan panel Laravel 13, database MySQL Laragon, dan halaman publik yang dirender oleh Rust dengan Axum dan Askama.

## Buka di komputer ini

| Layanan | Alamat |
| --- | --- |
| Panel admin | [Masuk ke panel](http://127.0.0.1:8000/admin) |
| Katalog utama | [Mabel Furniture Nabire](http://127.0.0.1:3000/lp/mabel-furniture-nabire) |
| Contoh sofa | [Sofa Minimalis](http://127.0.0.1:3000/lp/sofa-minimalis) |
| Contoh meja | [Set Meja Makan Kayu](http://127.0.0.1:3000/lp/promo-meja-makan) |

Akun admin lokal memakai email `admin@furniturenabire.com`.

Jika layanan berhenti, jalankan `./start-local.ps1` dari PowerShell di folder proyek. Skrip memakai PHP dan MySQL Laragon serta binary Rust pengembangan yang sudah dibangun. Log proses tersimpan di `.local`.

## Edit kampanye

1. Buka **Produk** untuk mengisi spesifikasi, harga, dan foto yang dapat digunakan oleh beberapa kampanye.
2. Buka **Kampanye**, buat halaman atau duplikat contoh, lalu atur judul, harga promo, warna, foto, tombol, dan urutan blok. Kolom yang kosong dapat memakai data dari produk atau pengaturan toko.
3. Tekan **Simpan draf**, buka **Pratinjau draf**, lalu tekan **Terbitkan draf tersimpan**. Jika harga atau foto produk berubah, terbitkan ulang halaman yang perlu diperbarui.
4. Isi **Pengaturan** dengan alamat toko, tautan peta, dan nomor WhatsApp resmi, atau masukkan kontak khusus pada kampanye, lalu terbitkan ulang. Gunakan format internasional angka saja, misalnya diawali `62` untuk Indonesia.
5. Untuk menayangkan beberapa produk, pilih produk di **Produk untuk blok katalog** dan aktifkan blok **Katalog produk**. Aktifkan **Alamat toko dan WhatsApp** untuk menampilkan bagian kontak.

Isi, foto, dan harga pada halaman contoh hanya data demo. Ganti dengan informasi produk asli sebelum memakai URL di iklan. [Foto sofa oleh JJ Nubi](https://unsplash.com/photos/cozy-modern-living-room-with-a-green-couch-OhsWBZElhKE) · [Foto meja oleh Elena Popova](https://unsplash.com/photos/brown-wooden-dining-table-with-chairs-d9iSRHiHNdk)

## Struktur dan pengaturan

- `admin/` berisi panel Blade, migrasi, API konten terbit, serta pengujian. Untuk instalasi baru, salin `.env.example`, atur koneksi MySQL dan token pratinjau acak, jalankan `composer install`, `php artisan key:generate`, `php artisan migrate`, `php artisan storage:link`, lalu buat akun dengan `php artisan admin:create email@domain.com`.
- `landing/` berisi renderer Rust. Jalankan `cargo build --locked` dari folder ini dengan toolchain Rust dan linker Windows yang siap. Untuk mesin ini, toolchain Rust terpasang lokal di `.toolchain`. Renderer mengambil konten dari `LANDING_API_URL` dan memakai token pratinjau yang sama dengan Laravel.
- Untuk hosting produksi, sajikan hanya `admin/public/` sebagai document root Laravel. Arahkan `/lp/*` ke proses Rust di belakang reverse proxy. Atur URL aplikasi, URL publik landing page, HTTPS, dan penyimpanan media untuk lingkungan produksi. Aplikasi saat ini berjalan di loopback komputer lokal.

