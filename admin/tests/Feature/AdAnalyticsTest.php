<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_clicks_count_once_and_a_chat_is_counted_only_after_it_is_recorded(): void
    {
        config(['landing.preview_token' => 'renderer-test-token']);
        $campaign = Campaign::create([
            'name' => 'Sofa',
            'slug' => 'sofa-iklan',
            'draft' => [],
            'active' => true,
            'published' => ['title' => 'Sofa'],
        ]);
        $reference = (string) Str::uuid();
        $event = [
            'slug' => $campaign->slug,
            'reference' => $reference,
            'event' => 'whatsapp',
            'utm_source' => 'facebook',
            'utm_campaign' => 'promo-sofa',
            'position' => 'product',
            'product' => 'Sofa kayu',
        ];

        $this->postJson('/api/v1/landing-events', $event)->assertForbidden();
        $this->withToken('renderer-test-token')->postJson('/api/v1/landing-events', $event)->assertNoContent();
        $this->postJson('/api/v1/landing-events', array_replace($event, ['position' => 'header', 'product' => '']))->assertNoContent();
        $this->assertDatabaseCount('ad_visits', 1);
        $this->assertDatabaseHas('ad_visits', ['reference' => $reference, 'position' => 'product', 'product' => 'Sofa kayu']);
        $this->assertDatabaseCount('ad_leads', 0);

        $dashboard = route('analytics.index', ['utm_source' => 'facebook', 'utm_campaign' => 'promo-sofa']);
        $this->get($dashboard)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($dashboard)
            ->assertOk()->assertViewHas('sessions', 1)->assertViewHas('clicks', 1)->assertViewHas('chats', 0);

        $today = now('Asia/Jayapura')->toDateString();
        $chat = ['reference' => $reference, 'received_on' => $today, 'status' => 'new'];
        $this->post(route('analytics.leads.store'), $chat)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('analytics.leads.store'), $chat)->assertSessionHasErrors('reference');
        $lead = $this->get($dashboard)->assertViewHas('chats', 1)->viewData('leads')->first();

        $this->put(route('analytics.leads.update', $lead->id), [
            'received_on' => $today, 'status' => 'sold', 'amount' => 1400000,
        ])->assertSessionHasNoErrors();

        foreach ([90000, 100000] as $amount) {
            $this->post(route('analytics.costs.store'), [
                'campaign_id' => $campaign->id,
                'spent_on' => $today,
                'utm_source' => 'facebook',
                'utm_campaign' => 'promo-sofa',
                'amount' => $amount,
            ])->assertSessionHasNoErrors();
        }

        $this->post(route('analytics.leads.store'), [
            'campaign_id' => $campaign->id, 'received_on' => $today, 'status' => 'new',
        ])->assertSessionHasNoErrors();
        $this->get($dashboard)->assertViewHas('orders', 1)->assertSee('Rp1.400.000')->assertSee('Rp100.000');
        $this->get(route('analytics.index'))->assertViewHas('chats', 2)->assertViewHas('costPerChat', 100000);
        $this->get(route('analytics.index', ['utm_source' => 'google']))
            ->assertViewHas('chats', 0)->assertViewHas('sessions', 0)->assertViewHas('cost', null);
    }
}
