<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LandingContent
{
    public const BLOCKS = [
        'hero' => 'Hero',
        'payment' => 'Bayar setelah barang sampai',
        'catalog' => 'Katalog produk',
        'gallery' => 'Galeri',
        'specs' => 'Spesifikasi',
        'offer' => 'Penawaran',
        'testimonial' => 'Testimoni',
        'faq' => 'FAQ',
        'location' => 'Alamat toko dan WhatsApp',
        'cta' => 'Tombol kontak',
    ];

    public static function settings(): array
    {
        return DB::table('store_settings')->pluck('value', 'key')->all();
    }

    public static function imageUrl(?string $image): string
    {
        if (! $image) {
            return '';
        }

        $url = Storage::disk('public')->url($image);

        return str_starts_with($url, '/') ? rtrim(config('app.url'), '/').$url : $url;
    }

    public static function snapshot(Campaign $campaign): array
    {
        $draft = $campaign->draft;
        $product = $campaign->product;
        $details = $product?->details ?? [];
        $settings = self::settings();
        $number = $draft['whatsapp'] ?? $settings['whatsapp'] ?? '';
        $title = $draft['title'] ?? $product?->name ?? $campaign->name;
        $brand = $draft['brand'] ?? $settings['brand'] ?? config('landing.brand');
        $logo = $draft['logo'] ?? $settings['logo'] ?? null;
        $message = $draft['message'] ?? "Halo, saya ingin bertanya tentang {$title}.";
        $hero = $draft['hero_image'] ?? $details['image'] ?? null;
        $price = $draft['price'] ?? $details['price'] ?? null;

        return self::applyPaymentMessage([
            'brand' => $brand,
            'logo' => self::imageUrl($logo),
            'logo_wordmark' => $logo === 'brand/mabel-furniture-nabire.png' && $brand === config('landing.brand'),
            'notice' => $draft['notice'] ?? '',
            'title' => $title,
            'subtitle' => $draft['subtitle'] ?? $details['description'] ?? '',
            'color' => $draft['color'] ?? '#315344',
            'hero_image' => self::imageUrl($hero),
            'gallery' => array_map(self::imageUrl(...), $draft['gallery'] ?? []),
            'catalog' => self::catalog($draft['catalog_ids'] ?? [], $number),
            'material' => $draft['material'] ?? $details['material'] ?? '',
            'dimensions' => $draft['dimensions'] ?? $details['dimensions'] ?? '',
            'variants' => $draft['variants'] ?? $details['variants'] ?? '',
            'shipping' => $draft['shipping'] ?? $details['shipping'] ?? '',
            'price' => self::rupiah($price),
            'promo_price' => self::rupiah($draft['promo_price'] ?? null),
            'cta_label' => $draft['cta_label'] ?? 'Tanya via WhatsApp',
            'whatsapp_url' => self::whatsapp($number, $message),
            'whatsapp_number' => $number,
            'address' => $draft['address'] ?? $settings['address'] ?? '',
            'map_url' => $draft['map_url'] ?? $settings['map_url'] ?? '',
            'seo_title' => $draft['seo_title'] ?? "{$title} | {$brand}",
            'seo_description' => $draft['seo_description'] ?? $draft['subtitle'] ?? $details['description'] ?? '',
            'share_image' => self::imageUrl($draft['share_image'] ?? $hero),
            'indexable' => (bool) ($draft['indexable'] ?? false),
            'blocks' => array_values(array_filter($draft['blocks'] ?? [], fn (array $block) => $block['enabled'])),
        ]);
    }

    public static function applyPaymentMessage(array $content): array
    {
        if (! collect($content['blocks'] ?? [])->contains(fn (array $block) => $block['type'] === 'payment')) {
            return $content;
        }

        $content['whatsapp_url'] = self::addPaymentToLink($content['whatsapp_url'] ?? '');
        foreach ($content['catalog'] ?? [] as $index => $product) {
            $content['catalog'][$index]['whatsapp_url'] = self::addPaymentToLink($product['whatsapp_url'] ?? '');
        }

        return $content;
    }

    private static function addPaymentToLink(string $url): string
    {
        if ($url === '') {
            return $url;
        }

        $query = parse_url($url, PHP_URL_QUERY) ?? '';
        parse_str($query, $parameters);
        $message = $parameters['text'] ?? '';
        $payment = 'Saya ingin bayar setelah barang sampai.';
        if (! is_string($message) || str_contains($message, $payment)) {
            return $url;
        }

        $parameters['text'] = trim($message."\n\n".$payment);

        return explode('?', $url, 2)[0].'?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }

    private static function catalog(array $ids, string $number): array
    {
        if ($ids === []) {
            return [];
        }

        $products = Product::whereKey($ids)->get()->keyBy('id');

        return collect($ids)->map(function (int $id) use ($products, $number) {
            $product = $products->get($id);
            if (! $product) {
                return null;
            }

            $details = $product->details;

            return [
                'name' => $product->name,
                'description' => $details['description'] ?? '',
                'image' => self::imageUrl($details['image'] ?? null),
                'price' => self::rupiah($details['price'] ?? null),
                'whatsapp_url' => self::whatsapp($number, "Halo, saya ingin menanyakan stok dan harga {$product->name}."),
            ];
        })->filter()->values()->all();
    }

    private static function whatsapp(string $number, string $message): string
    {
        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : '';
    }

    private static function rupiah(?int $amount): string
    {
        return $amount === null ? '' : 'Rp'.number_format($amount, 0, ',', '.');
    }
}
