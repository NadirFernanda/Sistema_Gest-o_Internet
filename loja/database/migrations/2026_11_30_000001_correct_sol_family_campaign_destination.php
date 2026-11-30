<?php

use App\Models\AdCampaign;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $home = rtrim(url('/'), '/');

        DB::table('ad_campaigns')
            ->where('placement', AdCampaign::SOL_PORTAL_PLACEMENT)
            ->where('campaign_type', 'own')
            ->whereIn('destination_url', [$home, $home.'/'])
            ->get(['id', 'title'])
            ->each(function ($campaign) use ($home): void {
                if (str_contains(Str::lower(Str::ascii($campaign->title)), 'famil')) {
                    DB::table('ad_campaigns')->where('id', $campaign->id)
                        ->update(['destination_url' => $home.'#planos-familiares']);
                }
            });
    }

    public function down(): void
    {
        // A corrected destination must not revert to the unrelated homepage.
    }
};
