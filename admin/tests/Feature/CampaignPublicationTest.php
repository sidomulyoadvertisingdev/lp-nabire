<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CampaignPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_publication_keeps_a_snapshot_and_duplicate_starts_private(): void
    {
        $product = Product::create(['name' => 'Sofa Awal', 'details' => ['price' => 4200000]]);
        $form = [
            'name' => 'Kampanye Sofa',
            'slug' => 'sofa',
            'product_id' => $product->id,
            'whatsapp' => '12025550100',
            'message' => 'Tanya sofa',
            'indexable' => '0',
            'blocks' => [['type' => 'hero', 'enabled' => '1']],
        ];

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
        $this->post(route('campaigns.store'), $form)->assertRedirect();
        $campaign = Campaign::where('slug', 'sofa')->sole();
        $this->get(route('campaigns.edit', $campaign))->assertOk()->assertSee('Tambah blok');
        $this->getJson('/api/v1/landing/sofa')->assertNotFound();

        $this->post(route('campaigns.publish', $campaign))->assertRedirect();
        $this->getJson('/api/v1/landing/sofa')
            ->assertJsonPath('title', 'Sofa Awal')
            ->assertJsonPath('price', 'Rp4.200.000')
            ->assertJsonPath('whatsapp_url', 'https://wa.me/12025550100?text=Tanya%20sofa');

        $product->update(['details' => ['price' => 4500000]]);
        $this->put(route('campaigns.update', $campaign), $form + ['title' => 'Sofa Baru'])->assertRedirect();
        $this->getJson('/api/v1/landing/sofa')->assertJsonPath('title', 'Sofa Awal')->assertJsonPath('price', 'Rp4.200.000');

        $this->post(route('campaigns.duplicate', $campaign))->assertRedirect();
        $copy = Campaign::where('id', '!=', $campaign->id)->sole();
        $this->assertNull($copy->published);
        $this->getJson('/api/v1/landing/'.$copy->slug)->assertNotFound();

        $this->post(route('campaigns.publish', $campaign))->assertRedirect();
        $this->getJson('/api/v1/landing/sofa')->assertJsonPath('title', 'Sofa Baru')->assertJsonPath('price', 'Rp4.500.000');
        $this->post(route('campaigns.disable', $campaign))->assertRedirect();
        $this->getJson('/api/v1/landing/sofa')->assertNotFound();
    }

    public function test_draft_preview_requires_a_session_and_disables_indexing(): void
    {
        config(['landing.preview_token' => 'test-preview']);
        Http::fake(['*/private/preview' => Http::response('<h1>Draf</h1>')]);
        $campaign = Campaign::create(['name' => 'Draf', 'slug' => 'draf', 'draft' => ['indexable' => true]]);
        $url = route('campaigns.preview', $campaign);

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertSee('Draf');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-preview')
            && $request['indexable'] === false);
    }

    public function test_catalog_and_store_contact_are_copied_into_the_published_page(): void
    {
        $sofa = Product::create(['name' => 'Sofa Tiga Dudukan', 'details' => ['price' => 4200000]]);
        $table = Product::create(['name' => 'Meja Kayu', 'details' => ['price' => 5100000]]);
        $this->actingAs(User::factory()->create());
        $this->put(route('settings.update'), [
            'brand' => 'Mebel Contoh',
            'address' => 'Alamat toko untuk pengujian',
            'map_url' => 'https://maps.example.com/toko',
            'whatsapp' => '12025550100',
        ])->assertRedirect();
        $this->post(route('campaigns.store'), [
            'name' => 'Katalog',
            'slug' => 'katalog',
            'catalog_ids' => [$table->id, $sofa->id],
            'indexable' => '0',
            'blocks' => [['type' => 'catalog', 'enabled' => '1'], ['type' => 'location', 'enabled' => '1']],
        ])->assertRedirect();
        $this->post(route('campaigns.publish', Campaign::where('slug', 'katalog')->sole()))->assertRedirect();

        $this->put(route('settings.update'), ['brand' => 'Mebel Contoh', 'address' => 'Alamat baru'])->assertRedirect();
        $this->getJson('/api/v1/landing/katalog')
            ->assertJsonPath('address', 'Alamat toko untuk pengujian')
            ->assertJsonPath('map_url', 'https://maps.example.com/toko')
            ->assertJsonPath('whatsapp_number', '12025550100')
            ->assertJsonPath('catalog.0.name', 'Meja Kayu')
            ->assertJsonPath('catalog.1.price', 'Rp4.200.000')
            ->assertJsonPath('catalog.1.whatsapp_url', 'https://wa.me/12025550100?text=Halo%2C%20saya%20ingin%20menanyakan%20stok%20dan%20harga%20Sofa%20Tiga%20Dudukan.');
    }
}
