<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\LandingContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function index()
    {
        return $this->edit(new Product);
    }

    public function edit(Product $product)
    {
        return view('admin.products', compact('product') + ['products' => Product::orderBy('name')->paginate(20)]);
    }

    public function store(Request $request)
    {
        return $this->update($request, new Product);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'material' => 'nullable|string|max:160',
            'dimensions' => 'nullable|string|max:160',
            'variants' => 'nullable|string|max:160',
            'shipping' => 'nullable|string|max:160',
            'price' => 'nullable|integer|min:0|max:999999999999',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
        ]);

        $details = collect($data)->except(['name', 'image'])->all();
        $details['image'] = $request->file('image')?->store('landing', 'public') ?? $product->details['image'] ?? null;
        $product->fill(['name' => $data['name'], 'details' => $details])->save();

        return to_route('products.edit', $product)->with('notice', 'Produk disimpan.');
    }

    public function settings()
    {
        return view('admin.settings', ['settings' => LandingContent::settings()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'brand' => 'required|string|max:80',
            'whatsapp' => 'nullable|regex:/^[1-9][0-9]{7,14}$/D',
            'address' => 'nullable|string|max:500',
            'map_url' => 'nullable|url:https|max:1000',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
        ]);

        $rows = [
            ['key' => 'brand', 'value' => $data['brand']],
            ['key' => 'whatsapp', 'value' => $data['whatsapp'] ?? ''],
            ['key' => 'address', 'value' => $data['address'] ?? ''],
            ['key' => 'map_url', 'value' => $data['map_url'] ?? ''],
        ];

        if ($request->hasFile('logo')) {
            $rows[] = ['key' => 'logo', 'value' => $request->file('logo')->store('landing', 'public')];
        }

        DB::table('store_settings')->upsert($rows, ['key'], ['value']);

        return back()->with('notice', 'Pengaturan toko disimpan.');
    }
}
