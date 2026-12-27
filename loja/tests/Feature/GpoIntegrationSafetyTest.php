<?php

namespace Tests\Feature;

use App\Models\AutovendaOrder;
use App\Models\WifiCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GpoIntegrationSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_emis_frames_keep_the_sandbox_and_allow_only_user_activated_top_navigation(): void
    {
        $views = [
            'resources/views/store/pagamento-gpo.blade.php',
            'resources/views/pages/pagar-plano-gpo.blade.php',
            'resources/views/reseller/pagamento-gpo.blade.php',
            'resources/views/reseller/manutencao-gpo.blade.php',
        ];

        foreach ($views as $view) {
            $content = file_get_contents(base_path($view));
            $this->assertNotFalse($content, "Could not read {$view}");
            $this->assertMatchesRegularExpression('/sandbox="([^"]+)"/', $content, $view);
            $this->assertSame(1, preg_match_all('/<iframe\b/i', $content), $view);
            $this->assertSame(0, preg_match('/<frame\b/i', $content), $view);

            preg_match('/sandbox="([^"]+)"/', $content, $matches);
            $permissions = explode(' ', $matches[1]);

            $this->assertContains('allow-top-navigation-by-user-activation', $permissions, $view);
            $this->assertContains('allow-popups', $permissions, $view);
            $this->assertNotContains('allow-top-navigation', $permissions, $view);
            $this->assertNotContains('allow-top-navigation-to-custom-protocols', $permissions, $view);
        }
    }

    public function test_production_gpo_callback_fails_closed_without_confirmed_ip_allowlist(): void
    {
        $this->app->detectEnvironment(static fn () => 'production');
        config(['services.gpo.callback_ips' => '']);

        $this->postJson(route('webhooks.gpo'), [])->assertServiceUnavailable();
    }

    public function test_staging_unsigned_gpo_callback_fails_closed_without_confirmed_ip_allowlist(): void
    {
        $this->app->detectEnvironment(static fn () => 'staging');
        config(['services.gpo.callback_ips' => '']);

        $this->postJson(route('webhooks.gpo'), [])->assertServiceUnavailable();
        $this->postJson(route('webhooks.gpo.family'), [])->assertServiceUnavailable();

    }

    public function test_production_starts_payment_with_a_signed_callback_without_an_ip_allowlist(): void
    {
        $this->app->detectEnvironment(static fn () => 'production');
        config([
            'services.gpo.callback_ips' => '',
            'services.gpo.frame_token' => 'merchant-frame-token',
            'services.gpo.frame_token_url' => 'https://emis.example/frameToken',
            'services.gpo.webframe_url' => 'https://emis.example/webframe',
        ]);
        Http::fake(['https://emis.example/frameToken' => Http::response([
            'id' => 'purchase-token',
            'timeToLive' => 300000,
        ])]);

        $order = $this->pendingOrder('AW310TEST');
        WifiCode::create(['code' => 'WIFI-TEST-001', 'plan_id' => 'daily', 'status' => WifiCode::STATUS_AVAILABLE]);

        $this->withSession(['checkout_owned_order_ids' => [$order->id]])
            ->get(route('gpo.show', $order))->assertOk()->assertSee('purchase-token');
        $request = Http::recorded()->first()[0];
        $callbackUrl = $request['callbackUrl'];
        $reference = $order->fresh()->payment_reference;
        $this->assertStringContainsString('signature=', $callbackUrl);
        $this->assertStringContainsString('gpo_ref='.$reference, $callbackUrl);

        $callback = [
            'merchantReferenceNumber' => $reference,
            'status' => 'ACCEPTED',
            'transactionType' => 'PAYMENT',
            'amount' => '350.00',
            'currency' => 'AOA',
        ];
        $this->postJson($callbackUrl, $callback)->assertOk();
        $this->assertSame(AutovendaOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertSame('WIFI-TEST-001', $order->fresh()->wifi_code);
    }

    public function test_signed_callback_rejects_a_different_reference_and_a_tampered_signature(): void
    {
        $this->app->detectEnvironment(static fn () => 'production');
        config(['services.gpo.callback_ips' => '']);
        $first = $this->pendingOrder('AWFIRST01');
        $second = $this->pendingOrder('AWSECOND01');
        $callbackUrl = app(\App\Services\GpoCallbackAccess::class)->url('webhooks.gpo', $first->payment_reference);
        $callback = [
            'merchantReferenceNumber' => $second->payment_reference,
            'status' => 'ACCEPTED',
            'transactionType' => 'PAYMENT',
            'amount' => '350.00',
            'currency' => 'AOA',
        ];

        $this->postJson($callbackUrl, $callback)->assertForbidden();
        $this->postJson($callbackUrl.'x', $callback)->assertForbidden();
        $this->assertSame(AutovendaOrder::STATUS_AWAITING_PAYMENT, $second->fresh()->status);
    }

    public function test_every_gpo_callback_requires_its_signed_reference_without_an_ip_allowlist(): void
    {
        $this->app->detectEnvironment(static fn () => 'production');
        config(['services.gpo.callback_ips' => '']);
        $access = app(\App\Services\GpoCallbackAccess::class);

        foreach (['webhooks.gpo', 'webhooks.gpo.reseller', 'webhooks.gpo.maintenance', 'webhooks.gpo.family'] as $routeName) {
            $url = $access->url($routeName, 'AWTEST01');
            $this->postJson($url, ['merchantReferenceNumber' => 'AWOTHER01'])->assertForbidden();
            $this->postJson($url.'x', ['merchantReferenceNumber' => 'AWTEST01'])->assertForbidden();
        }
    }

    public function test_accepted_payment_delivers_one_voucher_and_status_returns_it_to_the_checkout_session(): void
    {
        config(['services.gpo.callback_ips' => '127.0.0.1']);
        $order = $this->pendingOrder('AW310TEST');
        WifiCode::create(['code' => 'WIFI-TEST-001', 'plan_id' => 'daily', 'status' => WifiCode::STATUS_AVAILABLE]);
        WifiCode::create(['code' => 'WIFI-TEST-002', 'plan_id' => 'daily', 'status' => WifiCode::STATUS_AVAILABLE]);
        $callback = [
            'merchantReferenceNumber' => 'AW310TEST',
            'status' => 'ACCEPTED',
            'transactionType' => 'PAYMENT',
            'amount' => '350.00',
            'currency' => 'AOA',
        ];

        $this->postJson(route('webhooks.gpo'), $callback)->assertOk();
        $this->postJson(route('webhooks.gpo'), $callback)->assertOk();

        $this->assertSame(AutovendaOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertSame('WIFI-TEST-001', $order->fresh()->wifi_code);
        $this->assertSame(1, WifiCode::where('status', WifiCode::STATUS_USED)->count());
        $this->withSession(['checkout_owned_order_ids' => [$order->id]])
            ->getJson(route('gpo.status', $order))
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('wifi_code', 'WIFI-TEST-001');
    }

    private function pendingOrder(string $reference): AutovendaOrder
    {
        return AutovendaOrder::create([
            'plan_id' => 'daily',
            'plan_name' => 'Plano Diário',
            'quantity' => 1,
            'amount_aoa' => 350,
            'currency' => 'AOA',
            'customer_name' => 'Teste',
            'customer_email' => '',
            'customer_phone' => '',
            'status' => AutovendaOrder::STATUS_AWAITING_PAYMENT,
            'payment_method' => AutovendaOrder::METHOD_GPO,
            'payment_reference' => $reference,
            'payment_gateway' => 'gpo',
        ]);
    }

    public function test_refresh_reuses_the_live_emis_purchase_token_and_reference(): void
    {
        config([
            'services.gpo.frame_token' => 'merchant-frame-token',
            'services.gpo.frame_token_url' => 'https://emis.example/frameToken',
            'services.gpo.webframe_url' => 'https://emis.example/webframe',
        ]);
        Http::fake([
            'https://emis.example/frameToken' => Http::response([
                'id' => 'purchase-token',
                'timeToLive' => 300000,
            ]),
        ]);
        $order = AutovendaOrder::create([
            'plan_id' => 'daily',
            'plan_name' => 'Plano Diário',
            'quantity' => 1,
            'amount_aoa' => 200,
            'currency' => 'AOA',
            'customer_name' => 'Teste',
            'customer_email' => 'teste@example.ao',
            'customer_phone' => '244900000000',
            'status' => AutovendaOrder::STATUS_AWAITING_PAYMENT,
            'payment_method' => AutovendaOrder::METHOD_GPO,
        ]);

        $response = $this->withSession(['checkout_owned_order_ids' => [$order->id]])->get(route('gpo.show', $order))
            ->assertOk()
            ->assertSee('purchase-token')
            ->assertHeader('Content-Security-Policy')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString(
            'frame-src https://pagamentonline.emis.co.ao',
            $response->headers->get('Content-Security-Policy')
        );
        $document = new \DOMDocument();
        $previousErrorMode = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        $xpath = new \DOMXPath($document);
        $this->assertSame(
            0,
            $xpath->query(
                '//*[@id="gpoFrame"]/ancestor-or-self::*[@role="dialog" or self::dialog or contains(concat(" ", normalize-space(@class), " "), " modal ")]'
            )->length,
            'The EMIS iframe must not be launched from or embedded in a modal.'
        );
        $firstReference = $order->fresh()->payment_reference;
        $this->get(route('gpo.show', $order))->assertOk()->assertSee('purchase-token');

        $this->assertSame($firstReference, $order->fresh()->payment_reference);
        Http::assertSentCount(1);
    }

    public function test_expired_purchase_token_uses_a_new_reference_and_preserves_the_previous_one(): void
    {
        config([
            'services.gpo.frame_token' => 'merchant-frame-token',
            'services.gpo.frame_token_url' => 'https://emis.example/frameToken',
            'services.gpo.webframe_url' => 'https://emis.example/webframe',
        ]);
        Http::fake([
            'https://emis.example/frameToken' => Http::sequence()
                ->push(['id' => 'first-token', 'timeToLive' => 300000])
                ->push(['id' => 'second-token', 'timeToLive' => 300000]),
        ]);
        $order = AutovendaOrder::create([
            'plan_id' => 'daily',
            'plan_name' => 'Plano Diário',
            'quantity' => 1,
            'amount_aoa' => 200,
            'currency' => 'AOA',
            'customer_name' => 'Teste',
            'customer_email' => 'teste@example.ao',
            'customer_phone' => '244900000000',
            'status' => AutovendaOrder::STATUS_AWAITING_PAYMENT,
            'payment_method' => AutovendaOrder::METHOD_GPO,
        ]);

        $this->withSession(['checkout_owned_order_ids' => [$order->id]])
            ->get(route('gpo.show', $order))->assertOk()->assertSee('first-token');
        $firstReference = $order->fresh()->payment_reference;
        $this->travel(6)->minutes();
        $this->get(route('gpo.show', $order))->assertOk()->assertSee('second-token');

        $order->refresh();
        $this->assertNotSame($firstReference, $order->payment_reference);
        $this->assertContains($firstReference, $order->meta['gpo_references']);
        Http::assertSentCount(2);
    }
}
