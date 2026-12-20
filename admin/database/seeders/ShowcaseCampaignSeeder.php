<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Product;
use App\Support\LandingContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShowcaseCampaignSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $slug = 'mabel-furniture-nabire';
            if (Campaign::where('slug', $slug)->exists()) {
                return;
            }

            $sofa = Product::where('name', 'Sofa Minimalis')->firstOrFail();
            $meja = Product::where('name', 'Set Meja Makan Kayu')->firstOrFail();
            $images = array_values(array_filter([$sofa->details['image'] ?? null, $meja->details['image'] ?? null]));

            $campaign = Campaign::create([
                'name' => 'Katalog Mabel Furniture Nabire (Contoh)',
                'slug' => $slug,
                'draft' => [
                    'title' => 'Furnitur untuk rumah di Nabire',
                    'subtitle' => 'Lengkapi ruang keluarga dengan sofa tiga dudukan dan ruang makan dengan set meja kayu. Bandingkan ukuran, bahan, dan harga untuk memilih yang pas.',
                    'color' => '#3c5143',
                    'notice' => 'Contoh katalog. Foto, spesifikasi, dan harga hanya ilustrasi.',
                    'hero_image' => $sofa->details['image'] ?? null,
                    'gallery' => $images,
                    'catalog_ids' => [$sofa->id, $meja->id],
                    'cta_label' => 'Pesan via WhatsApp',
                    'message' => 'Halo Mabel Furniture Nabire, saya ingin menanyakan stok dan harga furnitur. Apakah bisa dibantu?',
                    'material' => 'Sofa berlapis kain dengan kaki kayu. Meja makan berfinishing natural.',
                    'dimensions' => 'Sofa 210 × 88 × 82 cm. Meja 160 × 85 × 75 cm.',
                    'seo_title' => 'Mabel Furniture Nabire | Katalog Sofa dan Meja Makan',
                    'seo_description' => 'Lihat contoh koleksi sofa dan set meja makan Mabel Furniture Nabire, lengkap dengan foto, ukuran, bahan, dan informasi pemesanan.',
                    'indexable' => false,
                    'blocks' => [
                        $this->block('hero'),
                        $this->block('catalog', 'Sofa dan set meja makan'),
                        $this->block('specs', 'Ukuran dan material', 'Ukur area penempatan serta akses masuk rumah sebelum memilih furnitur.'),
                        $this->block('gallery', 'Inspirasi ruang keluarga dan ruang makan'),
                        $this->block('offer', 'Cara memesan', "Pilih produk yang Anda minati.\nTanyakan stok, pilihan warna, dan biaya kirim lewat WhatsApp.\nSepakati rincian pesanan dengan toko sebelum membayar."),
                        $this->block('faq', 'Bagaimana cara memastikan furnitur muat?', 'Ukur panjang dan lebar ruangan, lalu periksa lebar pintu, lorong, atau tangga yang akan dilalui.'),
                        $this->block('faq', 'Bagaimana cara mengetahui stok dan biaya kirim?', 'Sebutkan nama produk dan kecamatan atau area tujuan. Minta toko mengonfirmasi stok, ongkos kirim, serta perkiraan waktu antar.'),
                        $this->block('location', 'Lokasi dan pemesanan', 'Mabel Furniture Nabire melayani pertanyaan produk dan pemesanan di Nabire.'),
                    ],
                ],
            ]);

            $campaign->update([
                'published' => LandingContent::snapshot($campaign),
                'published_at' => now(),
                'active' => true,
            ]);
        });
    }

    private function block(string $type, ?string $heading = null, ?string $body = null): array
    {
        return ['type' => $type, 'enabled' => true, 'heading' => $heading, 'body' => $body];
    }
}
