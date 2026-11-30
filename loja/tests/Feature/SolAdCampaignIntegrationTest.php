<?php

namespace Tests\Feature;

use App\Models\AdCampaign;
use App\Models\VoucherPlan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SolAdCampaignIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ads_commercial.enabled' => true,
            'services.ads_commercial.secret' => str_repeat('c', 32),
        ]);
    }

    public function test_sol_campaign_placement_is_available_in_the_admin_form(): void
    {
        config(['services.sg.admin_token' => 'test-admin-token']);

        $this->withSession(['sg_admin_authenticated' => true])
            ->get(route('admin.ads.create'))
            ->assertOk()
            ->assertSee('value="'.AdCampaign::SOL_PORTAL_PLACEMENT.'"', false)
            ->assertSee('Portal WiFi / SOL')
            ->assertSee('data-destination-url="'.url('/').'#planos-familiares"', false)
            ->assertSee('data-destination-url="'.route('reseller.apply').'"', false);
    }

    public function test_sol_campaign_requires_a_frequency_period_and_limit(): void
    {
        config(['services.sg.admin_token' => 'test-admin-token']);
        Storage::fake('public');

        $this->withSession(['sg_admin_authenticated' => true])
            ->post(route('admin.ads.store'), [
                'campaign_type' => 'own',
                'advertiser_name' => 'Anunciante de teste',
                'title' => 'Campanha SOL de teste',
                'image' => UploadedFile::fake()->image('sol.jpg'),
                'destination_url' => 'https://advertiser.example/offer',
                'button_text' => 'Saber mais',
                'placement' => AdCampaign::SOL_PORTAL_PLACEMENT,
                'active' => true,
            ])
            ->assertSessionHasErrors(['frequency_period', 'frequency_limit']);
    }

    public function test_campaign_without_bonus_requires_a_destination_for_saber_mais(): void
    {
        config(['services.sg.admin_token' => 'test-admin-token']);
        Storage::fake('public');

        $this->withSession(['sg_admin_authenticated' => true])
            ->post(route('admin.ads.store'), [
                'campaign_type' => 'own',
                'title' => 'Planos familiares',
                'image' => UploadedFile::fake()->image('familia.jpg'),
                'button_text' => 'Saber mais',
                'placement' => 'home_banner',
            ])
            ->assertSessionHasErrors(['destination_url']);
    }

    public function test_active_sol_campaign_is_rendered_with_local_image_and_safe_links(): void
    {
        config(['services.sol.ads_frame_origins' => 'https://na.solnms.net']);
        Storage::fake('public');
        Storage::disk('public')->put('ads/sol.png', $this->samplePng());
        $campaign = $this->createCampaign();
        $this->createPlan();
        VoucherPlan::create([
            'slug' => 'semanal',
            'name' => 'Plano Semanal',
            'validity_label' => '7 dias',
            'validity_minutes' => 10080,
            'speed_label' => 'Até 10 Mbps',
            'price_public_aoa' => 1000,
            'price_reseller_aoa' => 750,
            'active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->get(route('ads.portal-wifi'))->assertOk();
        $response->assertHeader('cache-control', 'no-store, private');
        $response->assertHeaderMissing('set-cookie');
        $response->assertSee('Campanha SOL de teste');
        $response->assertSee('class="campaign-section"', false);
        $response->assertSee('class="plans-section" id="planos"', false);
        $this->assertLessThan(
            strpos($response->getContent(), '<section class="plans-section"'),
            strpos($response->getContent(), '<section class="campaign-section"')
        );
        $response->assertSee('Navegue <span class="plans-heading__duration">24 horas</span><br>sem limites', false);
        $response->assertSee('Plano Diário');
        $response->assertDontSee('Plano Semanal');
        $response->assertSee('Comprar Agora');
        $response->assertSee('Ver Mais Opções');
        $response->assertSee('class="campaign__media"', false);
        $response->assertSee('object-fit: contain', false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('font-family: \'Inter\'', false);
        $response->assertSee('#f7b500', false);
        $response->assertSee('@media (max-width: 420px)', false);
        $response->assertSee('@media (max-width: 430px) and (max-height: 680px)', false);
        $response->assertSee('aspect-ratio: 16 / 9', false);
        $response->assertSee('.campaign { display: flex; flex-direction: column;', false);
        $response->assertDontSee('animation: ad-button-glow', false);
        $response->assertSee('animation: none !important', false);
        $response->assertSee('prefers-reduced-motion', false);
        $response->assertSee('Publicidade');
        $response->assertDontSee('Uma oferta para si');
        $response->assertDontSee('fonts.googleapis.com');
        $response->assertSee(route('ads.sol-image', $campaign->id), false);
        $response->assertSee('data-impression-url=', false);
        $this->assertStringContainsString('expires=', $response->getContent());

        $document = new \DOMDocument;
        $previousErrorMode = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);
        $xpath = new \DOMXPath($document);

        $this->assertSame(1, $xpath->query('//article[contains(@class,"campaign")]//img')->length);
        $imageUrl = $xpath->query('//article[contains(@class,"campaign")]//img')->item(0)->getAttribute('src');
        $this->assertStringStartsWith('/ads/sol/'.$campaign->id.'/image', parse_url($imageUrl, PHP_URL_PATH));
        $impressionUrl = $xpath->query('//article[contains(@class,"campaign")]')->item(0)->getAttribute('data-impression-url');
        $this->assertStringStartsWith('/ads/sol/'.$campaign->id.'/impression/', $impressionUrl);
        $this->assertSame(
            1,
            $xpath->query('//article[contains(@class,"campaign")]//a[@target="_blank" and contains(@rel,"noopener") and contains(@href,"/ads/sol/") and contains(@href,"/click/")]')->length
        );
        $clickUrl = $xpath->query('//article[contains(@class,"campaign")]//a[@target="_blank"]')->item(0)->getAttribute('href');
        $this->assertStringStartsWith('/ads/sol/'.$campaign->id.'/click/', $clickUrl);
        $this->assertSame(
            1,
            $xpath->query('//article[contains(@class,"campaign")]//a[@target="_top" and normalize-space(.)="Abrir nesta janela"]')->length
        );
        $this->assertSame(
            1,
            $xpath->query('//section[@aria-labelledby="plans-title"]//a[@target="_top" and contains(@href, "/checkout/diario")]')->length
        );
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="plans-title"]//article[contains(@class,"plan")]')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="plans-title"]//svg[contains(@class,"plan__clock") and @aria-hidden="true"]')->length);
        $moreOptions = $xpath->query('//a[contains(@class,"more-options") and @target="_top"]');
        $this->assertSame(1, $moreOptions->length);
        $this->assertSame(url('/').'#planos', $moreOptions->item(0)->getAttribute('href'));
        $this->assertStringContainsString("connect-src 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("img-src 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("script-src 'self'", $response->headers->get('Content-Security-Policy'));

        $script = file_get_contents(public_path('js/sol-ads.js'));
        $this->assertStringContainsString('new Image()', $script);
        $this->assertStringContainsString('sessionStorage', $script);
        $this->assertStringContainsString("matchMedia('(prefers-reduced-motion: reduce)')", $script);
        $this->assertStringContainsString("'reveal-on-scroll'", $script);
        $this->assertStringContainsString('new IntersectionObserver', $script);
        $this->assertStringNotContainsString('fetch(', $script);

        $visitorLogCount = DB::table('visitor_logs')->count();
        $this->get(route('ads.sol-image', $campaign->id))
            ->assertOk()
            ->assertHeader('cache-control', 'max-age=3600, public')
            ->assertHeaderMissing('set-cookie');
        $this->assertSame($visitorLogCount, DB::table('visitor_logs')->count());
    }

    public function test_sol_image_url_changes_when_the_creative_is_replaced(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('ads/first.png', $this->samplePng());
        Storage::disk('public')->put('ads/second.png', $this->samplePng());
        $campaign = $this->createCampaign(['image_path' => 'ads/first.png']);

        $firstUrl = route('ads.sol-image', [
            'campaign' => $campaign->id,
            'v' => substr(sha1('ads/first.png'), 0, 12),
        ]);
        $this->get(route('ads.portal-wifi'))->assertOk()->assertSee($firstUrl, false);

        $campaign->update(['image_path' => 'ads/second.png']);
        $secondUrl = route('ads.sol-image', [
            'campaign' => $campaign->id,
            'v' => substr(sha1('ads/second.png'), 0, 12),
        ]);
        $this->assertNotSame($firstUrl, $secondUrl);
        $this->get(route('ads.portal-wifi'))
            ->assertOk()
            ->assertSee($secondUrl, false)
            ->assertDontSee($firstUrl, false);
    }

    public function test_inactive_or_expired_sol_campaign_falls_back_to_plans(): void
    {
        $this->createPlan();
        $inactive = $this->createCampaign(['active' => false]);

        $this->get(route('ads.portal-wifi'))
            ->assertOk()
            ->assertSee('Plano Diário')
            ->assertSee('class="plans-grid"', false)
            ->assertSee('Duração · 24 horas')
            ->assertSee('Velocidade · Até 10 Mbps')
            ->assertSee('350 <span>Kz</span>', false)
            ->assertSee('Comprar Agora')
            ->assertDontSee('Campanha SOL de teste');

        $inactive->update(['active' => true, 'ends_at' => now()->subMinute()]);

        $this->get(route('ads.portal-wifi'))
            ->assertOk()
            ->assertSee('Plano Diário')
            ->assertDontSee('Campanha SOL de teste');
    }

    public function test_campaign_with_missing_creative_falls_back_to_plans(): void
    {
        $this->createPlan();
        $this->createCampaign();

        $this->get(route('ads.portal-wifi'))
            ->assertOk()
            ->assertSee('Plano Diário')
            ->assertDontSee('Campanha SOL de teste');
    }

    public function test_signed_sol_impressions_are_deduplicated_and_obey_frequency_limits(): void
    {
        config(['cache.stores.sol_ads.driver' => 'array']);
        Cache::store('sol_ads')->flush();
        $campaign = $this->createCampaign([
            'frequency_period' => 'day',
            'frequency_limit' => 1,
        ]);
        $pixelUrl = $this->signedUrl('ads.sol-impression', $campaign, str_repeat('a', 64));

        $this->get($pixelUrl)
            ->assertOk()
            ->assertHeader('content-type', 'image/gif')
            ->assertHeader('cache-control', 'no-store, private');
        $this->get($pixelUrl)->assertOk();

        $this->assertSame(1, (int) $campaign->fresh()->impressions_count);
        $this->assertSame(1, (int) DB::table('ad_campaign_period_impressions')
            ->where('ad_campaign_id', $campaign->id)
            ->where('frequency_period', 'day')
            ->value('impressions_count'));

        $otherViewerUrl = $this->signedUrl('ads.sol-impression', $campaign, str_repeat('e', 64));
        $this->get($otherViewerUrl)->assertNotFound();
        $this->assertSame(1, (int) $campaign->fresh()->impressions_count);

        $this->get(route('ads.portal-wifi'))
            ->assertOk()
            ->assertDontSee('Campanha SOL de teste');
    }

    public function test_signed_sol_tracking_urls_remain_valid_after_fifteen_minutes_and_expire_after_thirty_days(): void
    {
        config(['cache.stores.sol_ads.driver' => 'array']);
        Cache::store('sol_ads')->flush();
        $campaign = $this->createCampaign();
        $url = $this->signedUrl('ads.sol-impression', $campaign, str_repeat('b', 64));

        $this->get($url.'&tampered=1')->assertForbidden();
        $this->travel(16)->minutes();

        $this->get($url)
            ->assertOk()
            ->assertHeaderMissing('set-cookie');

        $clickUrl = $this->signedUrl('ads.sol-click', $campaign, str_repeat('c', 64));
        $this->travel(16)->minutes();
        $this->get($clickUrl)
            ->assertRedirect('https://advertiser.example/offer')
            ->assertHeader('cache-control', 'no-store, private')
            ->assertHeaderMissing('set-cookie');

        $this->travel(31)->days();
        $this->get($url)->assertForbidden();
        $this->get($clickUrl)->assertForbidden();
    }

    public function test_sol_click_counts_once_and_redirects_to_the_campaign_destination(): void
    {
        config(['cache.stores.sol_ads.driver' => 'array']);
        Cache::store('sol_ads')->flush();
        $campaign = $this->createCampaign();
        $clickUrl = $this->signedUrl('ads.sol-click', $campaign, str_repeat('d', 64));
        $this->assertStringContainsString('expires=', $clickUrl);

        $this->get($clickUrl)->assertRedirect('https://advertiser.example/offer');
        $this->get($clickUrl)->assertRedirect('https://advertiser.example/offer');

        $this->assertSame(1, (int) $campaign->fresh()->clicks_count);
    }

    public function test_family_campaign_with_old_homepage_destination_opens_family_plans_only(): void
    {
        config(['cache.stores.sol_ads.driver' => 'array']);
        Cache::store('sol_ads')->flush();

        $family = $this->createCampaign([
            'campaign_type' => 'own',
            'title' => 'AngolaWiFi — Planos família',
            'destination_url' => url('/'),
        ]);
        $reseller = $this->createCampaign([
            'campaign_type' => 'own',
            'title' => 'Agente revendedor',
            'destination_url' => route('reseller.apply'),
        ]);

        $this->get($this->signedUrl('ads.sol-click', $family, str_repeat('e', 64)))
            ->assertRedirect(url('/').'#planos-familiares');
        $this->get($this->signedUrl('ads.sol-click', $reseller, str_repeat('f', 64)))
            ->assertRedirect(route('reseller.apply'));

        $migration = require database_path('migrations/2026_11_30_000001_correct_sol_family_campaign_destination.php');
        $migration->up();

        $this->assertSame(url('/').'#planos-familiares', $family->fresh()->destination_url);
        $this->assertSame(route('reseller.apply'), $reseller->fresh()->destination_url);
    }

    public function test_prune_command_removes_only_expired_sol_tracking_keys_from_database_cache(): void
    {
        config(['cache.stores.sol_ads.driver' => 'database']);
        $store = Cache::store('sol_ads')->getStore();
        $prefix = $store->getPrefix();
        $databaseCache = Cache::store('sol_ads');
        $databaseCache->put('sol_ad_impression:expired', true, 3600);
        $databaseCache->put('sol_ad_impression:active', true, 3600);
        $databaseCache->put('unrelated:expired', true, 3600);

        DB::table('cache')
            ->where('key', $prefix.'sol_ad_impression:expired')
            ->update(['expiration' => now()->subMinute()->timestamp]);
        DB::table('cache')
            ->where('key', $prefix.'unrelated:expired')
            ->update(['expiration' => now()->subMinute()->timestamp]);

        $this->artisan('ads:prune-sol-tracking-cache')
            ->expectsOutputToContain('Pruned 1 expired SOL advertising tracking keys.')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('cache', ['key' => $prefix.'sol_ad_impression:expired']);
        $this->assertDatabaseHas('cache', ['key' => $prefix.'sol_ad_impression:active']);
        $this->assertDatabaseHas('cache', ['key' => $prefix.'unrelated:expired']);
    }

    public function test_prune_command_removes_only_expired_sol_file_cache_entries(): void
    {
        config(['cache.stores.sol_ads.driver' => 'file']);
        $solCache = Cache::store('sol_ads');
        $solStore = $solCache->getStore();
        $solCache->put('sol_ad_impression:expired', true, 3600);
        $solCache->put('sol_ad_impression:active', true, 3600);
        $unrelatedCache = Cache::store('file');
        $unrelatedCache->put('unrelated:expired', true, 3600);
        $expiredPath = $solStore->path('sol_ad_impression:expired');
        $contents = file_get_contents($expiredPath);
        file_put_contents($expiredPath, now()->subMinute()->timestamp.substr($contents, 10));

        $this->artisan('ads:prune-sol-tracking-cache')
            ->expectsOutputToContain('Pruned 1 expired SOL advertising tracking files.')
            ->assertExitCode(0);

        $this->assertFileDoesNotExist($expiredPath);
        $this->assertTrue($solCache->get('sol_ad_impression:active'));
        $this->assertTrue($unrelatedCache->get('unrelated:expired'));

        $solCache->forget('sol_ad_impression:active');
        $unrelatedCache->forget('unrelated:expired');
    }

    public function test_tracking_prune_is_scheduled_at_0315_angola_time(): void
    {
        $this->artisan('schedule:list')->assertExitCode(0);

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'ads:prune-sol-tracking-cache'));

        $this->assertNotNull($event);
        $this->assertSame('15 3 * * *', $event->expression);
        $this->assertSame('Africa/Luanda', $event->timezone);
    }

    private function createCampaign(array $overrides = []): AdCampaign
    {
        return AdCampaign::create(array_merge([
            'campaign_type' => 'sponsored',
            'advertiser_name' => 'Anunciante de teste',
            'title' => 'Campanha SOL de teste',
            'description' => 'Descrição da campanha',
            'image_path' => 'ads/sol.png',
            'destination_url' => 'https://advertiser.example/offer',
            'button_text' => 'Saber mais',
            'placement' => AdCampaign::SOL_PORTAL_PLACEMENT,
            'active' => true,
        ], $overrides));
    }

    private function createPlan(): VoucherPlan
    {
        return VoucherPlan::create([
            'slug' => 'diario',
            'name' => 'Plano Diário',
            'validity_label' => '24 horas',
            'validity_minutes' => 1440,
            'speed_label' => 'Até 10 Mbps',
            'price_public_aoa' => 350,
            'price_reseller_aoa' => 250,
            'active' => true,
            'sort_order' => 1,
        ]);
    }

    private function signedUrl(string $route, AdCampaign $campaign, string $nonce): string
    {
        return URL::temporarySignedRoute(
            $route,
            now()->addDays(30),
            ['campaign' => $campaign->id, 'nonce' => $nonce],
            false
        );
    }

    private function samplePng(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pWQAAAAASUVORK5CYII=',
            true
        );
    }
}
