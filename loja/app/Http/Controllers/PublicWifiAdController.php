<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Models\VoucherPlan;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class PublicWifiAdController extends Controller
{
    private const SOL_TRACKING_URL_TTL_DAYS = 30;

    public function showOwnCampaign(int $campaign): Response
    {
        $ad = AdCampaign::query()
            ->where('campaign_type', 'own')
            ->where('placement', AdCampaign::SOL_PORTAL_PLACEMENT)
            ->findOrFail($campaign);

        return response()->view('store.own-campaign', ['campaign' => $ad]);
    }

    public function index(): Response
    {
        $campaigns = AdCampaign::available(AdCampaign::SOL_PORTAL_PLACEMENT)
            ->with('bonusPlan')
            ->get()
            ->filter(function (AdCampaign $candidate): bool {
                return Storage::disk('public')->exists($candidate->image_path)
                    && ($candidate->campaign_type !== 'own'
                        || $candidate->clickDestinationUrl() !== route('ads.own-campaign', $candidate->id))
                    && ($candidate->campaign_type !== 'own'
                        || ! $candidate->bonus_plan_slug
                        || ($candidate->bonusPlan?->active
                        && \App\Models\WifiCode::where('plan_id', $candidate->bonus_plan_slug)
                            ->where('status', \App\Models\WifiCode::STATUS_AVAILABLE)
                            ->whereNull('reseller_purchase_id')
                            ->whereNull('autovenda_order_id')
                            ->exists()));
            });
        $campaign = $campaigns->isEmpty() ? null : $campaigns->random();
        $impressionNonce = $campaign ? bin2hex(random_bytes(32)) : null;
        $clickNonce = $campaign ? bin2hex(random_bytes(32)) : null;
        $secondaryClickNonce = $campaign ? bin2hex(random_bytes(32)) : null;
        $dailyPlan = VoucherPlan::active()->where('slug', 'diario')->first([
            'slug', 'name', 'validity_label', 'speed_label', 'price_public_aoa',
        ]);

        return response()->view('store.portal-wifi-ad', [
            'campaign' => $campaign,
            'impressionUrl' => $campaign
                ? URL::signedRoute(
                    'ads.sol-impression',
                    ['campaign' => $campaign->id, 'nonce' => $impressionNonce],
                    now()->addDays(self::SOL_TRACKING_URL_TTL_DAYS),
                    false
                )
                : null,
            'clickUrl' => $campaign
                ? URL::signedRoute(
                    'ads.sol-click',
                    ['campaign' => $campaign->id, 'nonce' => $clickNonce, 'action' => 'primary'],
                    now()->addDays(self::SOL_TRACKING_URL_TTL_DAYS),
                    false
                )
                : null,
            'secondaryClickUrl' => $campaign
                ? URL::signedRoute(
                    'ads.sol-click',
                    ['campaign' => $campaign->id, 'nonce' => $secondaryClickNonce, 'action' => 'secondary'],
                    now()->addDays(self::SOL_TRACKING_URL_TTL_DAYS),
                    false
                )
                : null,
            'dailyPlan' => $dailyPlan,
        ])->header('Cache-Control', 'no-store, private');
    }
}
