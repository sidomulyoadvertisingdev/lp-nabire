<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdAnalyticsController extends Controller
{
    public function track(Request $request): Response
    {
        $token = config('landing.preview_token');
        abort_unless(is_string($token) && $token !== '' && hash_equals($token, $request->bearerToken() ?? ''), 403);

        $data = $request->validate([
            'slug' => 'required|string|max:140',
            'event' => 'required|in:visit,whatsapp',
            'reference' => 'required|uuid',
            'utm_source' => 'nullable|string|max:100',
            'utm_medium' => 'nullable|string|max:100',
            'utm_campaign' => 'nullable|string|max:100',
            'utm_content' => 'nullable|string|max:100',
            'product' => 'nullable|string|max:150',
            'position' => 'nullable|in:header,hero,product,contact,mobile',
        ]);
        $campaign = Campaign::where('slug', $data['slug'])->where('active', true)->whereNotNull('published')->firstOrFail();
        $reference = strtolower($data['reference']);
        DB::transaction(function () use ($campaign, $data, $reference) {
            DB::table('ad_visits')->insertOrIgnore([
                'campaign_id' => $campaign->id,
                'reference' => $reference,
                'utm_source' => $data['utm_source'] ?? '',
                'utm_medium' => $data['utm_medium'] ?? '',
                'utm_campaign' => $data['utm_campaign'] ?? '',
                'utm_content' => $data['utm_content'] ?? '',
                'visited_at' => now(),
            ]);
            if ($data['event'] === 'whatsapp') {
                DB::table('ad_visits')->where('campaign_id', $campaign->id)->where('reference', $reference)
                    ->whereNull('clicked_at')->update([
                        'clicked_at' => now(),
                        'product' => $data['product'] ?? '',
                        'position' => $data['position'] ?? '',
                    ]);
            }
        });

        return response()->noContent();
    }

    public function index(Request $request): View
    {
        $request->merge([
            'from' => $request->input('from') ?: now('Asia/Jayapura')->subDays(29)->toDateString(),
            'to' => $request->input('to') ?: now('Asia/Jayapura')->toDateString(),
        ]);
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'utm_source' => 'nullable|string|max:100',
            'utm_campaign' => 'nullable|string|max:100',
        ]);
        $campaigns = Campaign::orderBy('name')->get(['id', 'name', 'slug', 'active']);
        $start = Carbon::parse($filters['from'], 'Asia/Jayapura')->setTimezone(config('app.timezone'));
        $end = Carbon::parse($filters['to'], 'Asia/Jayapura')->addDay()->setTimezone(config('app.timezone'));
        $visits = DB::table('ad_visits as visits')->where('visits.visited_at', '>=', $start)->where('visits.visited_at', '<', $end);
        $costs = DB::table('ad_costs as costs')->whereBetween('costs.spent_on', [$filters['from'], $filters['to']]);
        $leads = DB::table('ad_leads as leads')->leftJoin('ad_visits as visits', 'visits.id', '=', 'leads.ad_visit_id')
            ->whereBetween('leads.received_on', [$filters['from'], $filters['to']]);

        if (! empty($filters['campaign_id'])) {
            $visits->where('visits.campaign_id', $filters['campaign_id']);
            $costs->where('costs.campaign_id', $filters['campaign_id']);
            $leads->where('leads.campaign_id', $filters['campaign_id']);
        }
        foreach (['utm_source', 'utm_campaign'] as $dimension) {
            if (! empty($filters[$dimension])) {
                $visits->where('visits.'.$dimension, $filters[$dimension]);
                $leads->where('visits.'.$dimension, $filters[$dimension]);
                $costs->where('costs.'.$dimension, $filters[$dimension]);
            }
        }

        $sessions = (clone $visits)->count();
        $clicks = (clone $visits)->whereNotNull('clicked_at')->count();
        $chats = (clone $leads)->count();
        $orders = (clone $leads)->where('status', 'sold')->count();
        $revenue = (clone $leads)->where('status', 'sold')->sum('amount');
        $cost = $costs->exists() ? $costs->sum('amount') : null;
        $matchedCosts = (clone $costs)->select('costs.id')
            ->whereColumn('costs.campaign_id', 'visits.campaign_id')
            ->whereColumn('costs.utm_source', 'visits.utm_source')
            ->whereColumn('costs.utm_campaign', 'visits.utm_campaign');
        $attributedLeads = (clone $leads)->where('visits.utm_source', '!=', '')->whereExists($matchedCosts);
        $matchedSpend = (clone $costs)->where('utm_source', '!=', '')->sum('amount');
        $paidChats = (clone $attributedLeads)->count();
        $paidOrders = $attributedLeads->where('status', 'sold')->count();
        $costPerChat = $paidChats ? $matchedSpend / $paidChats : null;
        $costPerOrder = $paidOrders ? $matchedSpend / $paidOrders : null;
        $buttons = (clone $visits)->whereNotNull('clicked_at')->select('position', 'product')
            ->selectRaw('COUNT(*) as clicks')->groupBy('position', 'product')->orderByDesc('clicks')->limit(15)->get();
        $sources = $visits->join('campaigns', 'campaigns.id', '=', 'visits.campaign_id')
            ->select('campaigns.name', 'visits.utm_source', 'visits.utm_medium', 'visits.utm_campaign', 'visits.utm_content')
            ->selectRaw('COUNT(*) as sessions, COUNT(visits.clicked_at) as clicks')
            ->groupBy('campaigns.id', 'campaigns.name', 'visits.utm_source', 'visits.utm_medium', 'visits.utm_campaign', 'visits.utm_content')
            ->orderByDesc('sessions')->paginate(15, ['*'], 'sources')->withQueryString();
        $leads = $leads->join('campaigns', 'campaigns.id', '=', 'leads.campaign_id')
            ->select('leads.*', 'campaigns.name', 'visits.reference', 'visits.product')
            ->orderByDesc('leads.received_on')->orderByDesc('leads.id')->paginate(15, ['*'], 'leads')->withQueryString();

        return view('admin.analytics', compact(
            'filters', 'campaigns', 'sessions', 'clicks', 'chats', 'orders', 'revenue', 'cost',
            'costPerChat', 'costPerOrder', 'sources', 'buttons', 'leads'
        ));
    }

    public function saveLead(Request $request): RedirectResponse
    {
        $data = $this->leadData($request, [
            'campaign_id' => 'nullable|required_without:reference|exists:campaigns,id',
            'reference' => 'nullable|uuid',
        ]);
        $reference = $data['reference'] ?? null;
        $visit = $reference ? DB::table('ad_visits')->where('reference', strtolower($reference))->whereNotNull('clicked_at')->first() : null;
        if ($reference && ! $visit) {
            throw ValidationException::withMessages(['reference' => 'Kode referensi tidak ditemukan pada klik WhatsApp.']);
        }

        $lead = [
            'campaign_id' => $visit?->campaign_id ?? $data['campaign_id'],
            'ad_visit_id' => $visit?->id,
            'status' => $data['status'],
            'amount' => $data['status'] === 'sold' ? $data['amount'] : null,
            'received_on' => $data['received_on'],
        ];
        if ($visit) {
            $created = DB::table('ad_leads')->insertOrIgnore($lead);
            if (! $created) {
                throw ValidationException::withMessages(['reference' => 'Chat ini sudah dicatat. Ubah statusnya di daftar chat.']);
            }
        } else {
            DB::table('ad_leads')->insert($lead);
        }

        return back()->with('notice', 'Chat WhatsApp dicatat.');
    }

    public function updateLead(Request $request, int $lead): RedirectResponse
    {
        $data = $this->leadData($request);
        abort_unless(DB::table('ad_leads')->where('id', $lead)->exists(), 404);
        DB::table('ad_leads')->where('id', $lead)->update([
            'status' => $data['status'],
            'amount' => $data['status'] === 'sold' ? $data['amount'] : null,
            'received_on' => $data['received_on'],
        ]);

        return back()->with('notice', 'Status chat diperbarui.');
    }

    private function leadData(Request $request, array $rules = []): array
    {
        return $request->validate($rules + [
            'received_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jayapura')->toDateString(),
            'status' => ['required', Rule::in(['new', 'follow_up', 'sold'])],
            'amount' => 'nullable|required_if:status,sold|integer|min:0|max:999999999999',
        ]);
    }

    public function saveCost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campaign_id' => 'required|exists:campaigns,id',
            'spent_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jayapura')->toDateString(),
            'utm_source' => 'nullable|string|max:100',
            'utm_campaign' => 'nullable|string|max:100',
            'amount' => 'required|integer|min:0|max:999999999999',
        ]);
        $data['utm_source'] ??= '';
        $data['utm_campaign'] ??= '';
        DB::table('ad_costs')->upsert([$data], ['campaign_id', 'spent_on', 'utm_source', 'utm_campaign'], ['amount']);

        return back()->with('notice', 'Biaya iklan disimpan.');
    }
}
