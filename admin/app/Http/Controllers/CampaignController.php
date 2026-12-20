<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Product;
use App\Support\LandingContent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    public function index()
    {
        return view('admin.campaigns', ['campaigns' => Campaign::latest('updated_at')->paginate(20)]);
    }

    public function create()
    {
        $blocks = collect(LandingContent::BLOCKS)->keys()->map(fn (string $type) => [
            'type' => $type, 'enabled' => ! in_array($type, ['testimonial', 'faq']),
        ])->all();

        return $this->editor(new Campaign(['draft' => ['blocks' => $blocks]]));
    }

    public function edit(Campaign $campaign)
    {
        return $this->editor($campaign);
    }

    private function editor(Campaign $campaign)
    {
        return view('admin.campaign', [
            'campaign' => $campaign,
            'products' => Product::orderBy('name')->get(),
            'types' => LandingContent::BLOCKS,
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Campaign);
    }

    public function update(Request $request, Campaign $campaign)
    {
        return $this->save($request, $campaign);
    }

    private function save(Request $request, Campaign $campaign)
    {
        $slugRule = Rule::unique('campaigns', 'slug')->ignore($campaign->id);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slugRule],
            'product_id' => 'nullable|exists:products,id',
            'catalog_ids' => 'sometimes|array|max:24',
            'catalog_ids.*' => 'required|integer|distinct|exists:products,id',
            'title' => 'nullable|string|max:160',
            'subtitle' => 'nullable|string|max:1000',
            'brand' => 'nullable|string|max:80',
            'color' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/D',
            'whatsapp' => 'nullable|regex:/^[1-9][0-9]{7,14}$/D',
            'message' => 'nullable|string|max:500',
            'cta_label' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'map_url' => 'nullable|url:https|max:1000',
            'notice' => 'nullable|string|max:200',
            'material' => 'nullable|string|max:160',
            'dimensions' => 'nullable|string|max:160',
            'variants' => 'nullable|string|max:160',
            'shipping' => 'nullable|string|max:160',
            'price' => 'nullable|integer|min:0|max:999999999999',
            'promo_price' => 'nullable|integer|min:0|max:999999999999',
            'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:320',
            'indexable' => 'required|boolean',
            'hero_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'share_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'remove_hero_image' => 'sometimes|boolean',
            'remove_logo' => 'sometimes|boolean',
            'remove_share_image' => 'sometimes|boolean',
            'gallery' => 'sometimes|array|max:8',
            'gallery.*' => 'image|mimes:jpeg,png,webp|max:5120',
            'gallery_remove' => 'sometimes|array|max:8',
            'gallery_remove.*' => 'integer|min:0|max:7',
            'blocks' => 'sometimes|array|max:30',
            'blocks.*' => 'array:type,enabled,heading,body',
            'blocks.*.type' => ['required', Rule::in(array_keys(LandingContent::BLOCKS))],
            'blocks.*.enabled' => 'required|boolean',
            'blocks.*.heading' => 'nullable|string|max:160',
            'blocks.*.body' => 'nullable|string|max:2500',
        ]);

        try {
            DB::transaction(function () use ($campaign, $data, $request) {
                $current = $campaign->exists ? Campaign::lockForUpdate()->findOrFail($campaign->id) : $campaign;
                if ($current->published_at && $data['slug'] !== $current->slug) {
                    throw ValidationException::withMessages(['slug' => 'URL halaman yang sudah terbit tetap dipakai agar tautan iklan berfungsi.']);
                }

                $draft = collect($data)->except([
                    'name', 'slug', 'product_id', 'hero_image', 'logo', 'share_image',
                    'remove_hero_image', 'remove_logo', 'remove_share_image', 'gallery', 'gallery_remove', 'blocks',
                ])->all();

                $gallery = array_diff_key($current->draft['gallery'] ?? [], array_flip($data['gallery_remove'] ?? []));
                if (count($gallery) + count($data['gallery'] ?? []) > 8) {
                    throw ValidationException::withMessages(['gallery' => 'Galeri dapat memuat hingga 8 foto.']);
                }

                foreach (['hero_image', 'logo', 'share_image'] as $field) {
                    $draft[$field] = $request->file($field)?->store('landing', 'public')
                        ?? (empty($data['remove_'.$field]) ? ($current->draft[$field] ?? null) : null);
                }

                foreach ($data['gallery'] ?? [] as $file) {
                    $gallery[] = $file->store('landing', 'public');
                }

                $draft['gallery'] = array_values($gallery);
                $draft['blocks'] = array_values($data['blocks'] ?? []);
                $current->fill([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'product_id' => $data['product_id'] ?? null,
                    'draft' => $draft,
                ])->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'URL ini sudah dipakai.']);
        }

        return to_route('campaigns.edit', $campaign)->with('notice', 'Draf disimpan.');
    }

    public function duplicate(Campaign $campaign)
    {
        $copy = $campaign->replicate(['published', 'published_at', 'active']);
        $copy->name = mb_substr($campaign->name, 0, 145).' (2)';
        $copy->slug = rtrim(substr($campaign->slug, 0, 125), '-').'-'.strtolower(str()->random(10));
        $copy->active = false;
        $copy->save();

        return to_route('campaigns.edit', $copy)->with('notice', 'Salinan dibuat sebagai draf.');
    }

    public function publish(Campaign $campaign)
    {
        DB::transaction(function () use ($campaign) {
            $current = Campaign::lockForUpdate()->findOrFail($campaign->id);
            $content = LandingContent::snapshot($current);

            if ($content['blocks'] === []) {
                throw ValidationException::withMessages(['blocks' => 'Aktifkan setidaknya satu blok sebelum menerbitkan.']);
            }

            $current->update(['published' => $content, 'published_at' => now(), 'active' => true]);
        });

        return back()->with('notice', 'Halaman diterbitkan.');
    }

    public function disable(Campaign $campaign)
    {
        $campaign->update(['active' => false]);

        return back()->with('notice', 'Halaman dinonaktifkan.');
    }

    public function preview(Campaign $campaign)
    {
        $token = config('landing.preview_token');
        abort_unless(is_string($token) && $token !== '', 503, 'Token pratinjau belum dikonfigurasi.');
        $content = LandingContent::snapshot($campaign);
        $content['indexable'] = false;
        $content['testimonial_assets'] = rtrim(config('landing.public_url'), '/');

        try {
            $response = Http::withToken($token)->timeout(5)
                ->post(rtrim(config('landing.renderer_url'), '/').'/private/preview', $content);
        } catch (ConnectionException) {
            abort(503, 'Layanan pratinjau belum tersedia.');
        }

        abort_unless($response->ok(), 503, 'Layanan pratinjau belum tersedia.');

        return response($response->body())->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
