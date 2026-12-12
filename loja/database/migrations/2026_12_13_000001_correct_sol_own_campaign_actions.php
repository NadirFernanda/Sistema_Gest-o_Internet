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
            ->get(['id', 'title', 'destination_url'])
            ->each(function ($campaign) use ($home): void {
                $destination = rtrim($campaign->destination_url ?: '', '/');
                if ($destination !== $home && ! str_starts_with($destination, $home.'#')) {
                    return;
                }

                $title = Str::lower(Str::ascii($campaign->title));
                if (str_contains($title, 'revendedor')) {
                    $url = route('reseller.apply');
                    $label = 'Quero ser revendedor';
                } elseif (str_contains($title, 'famil')) {
                    $url = $home.'#planos-familiares';
                    $label = 'Ver planos familiares';
                } elseif (str_contains($title, 'internet para todos')) {
                    $url = $home.'#planos';
                    $label = 'Ver planos';
                } else {
                    return;
                }

                DB::table('ad_campaigns')->where('id', $campaign->id)->update([
                    'destination_url' => $url,
                    'button_text' => $label,
                ]);
            });
    }

    public function down(): void
    {
        // Destinos corrigidos não devem voltar a apontar para a página genérica.
    }
};
