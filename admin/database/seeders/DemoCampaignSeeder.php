<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Product;
use App\Support\LandingContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoCampaignSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['sofa-minimalis', 'Sofa Minimalis', 'Sofa tiga dudukan untuk ruang keluarga.', 'Kain pelapis dan kaki kayu', '210 × 88 × 82 cm', 4800000, 4250000, '#3c5143', 'sofa.jpg'],
            ['promo-meja-makan', 'Set Meja Makan Kayu', 'Meja makan kayu untuk berkumpul bersama keluarga.', 'Kayu dengan finishing natural', '160 × 85 × 75 cm', 6500000, 5700000, '#714b33', 'meja.jpg'],
        ];

        foreach ($examples as [$slug, $name, $description, $material, $dimensions, $price, $promo, $color, $file]) {
            DB::transaction(function () use ($slug, $name, $description, $material, $dimensions, $price, $promo, $color, $file) {
                if (Campaign::where('slug', $slug)->exists()) {
                    return;
                }

                $path = 'demo/'.$file;
                $image = Storage::disk('public')->exists($path) ? $path : null;
                $product = Product::create([
                    'name' => $name,
                    'details' => compact('description', 'material', 'dimensions', 'price', 'image'),
                ]);

                $campaign = Campaign::create([
                    'name' => $name.' (Demo)',
                    'slug' => $slug,
                    'product_id' => $product->id,
                    'draft' => [
                        'color' => $color,
                        'gallery' => $image ? [$image] : [],
                        'promo_price' => $promo,
                        'blocks' => [
                            ['type' => 'hero', 'enabled' => true],
                            ['type' => 'specs', 'enabled' => true],
                            ['type' => 'gallery', 'enabled' => true],
                            ['type' => 'offer', 'enabled' => true, 'body' => 'Contoh penawaran kampanye '.config('landing.brand').'.'],
                            ['type' => 'cta', 'enabled' => true],
                        ],
                    ],
                ]);
                $campaign->update(['published' => LandingContent::snapshot($campaign), 'published_at' => now(), 'active' => true]);
            });
        }
    }
}
