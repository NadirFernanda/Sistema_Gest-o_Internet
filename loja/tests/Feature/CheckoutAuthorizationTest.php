<?php

namespace Tests\Feature;

use App\Models\AutovendaOrder;
use App\Models\FamilyPlanRequest;
use App\Models\VoucherPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CheckoutAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_development_autologin_route_is_not_available(): void
    {
        $this->get('/dev-autologin/agente@example.test')->assertNotFound();
    }

    public function test_family_checkout_collects_details_without_public_phone_lookup(): void
    {
        $this->get(route('family.request.show', ['plan_id' => 'family', 'plan_name' => 'Familiar']))
            ->assertOk()
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="customer_phone"', false)
            ->assertSee('name="customer_email"', false);
        $this->post('/cliente-lookup', ['phone' => '923456789'])->assertNotFound();
    }

    public function test_paid_voucher_cannot_be_read_by_order_id_or_unowned_signed_link(): void
    {
        $order = $this->paidOrder('victim@example.test');
        $confirmationUrl = URL::signedRoute('store.checkout.confirm', ['order' => $order->id]);

        $this->get(route('gpo.show', $order))->assertForbidden();
        $this->get($confirmationUrl)->assertForbidden();
        $this->getJson(route('gpo.status', $order))->assertForbidden();
        $this->withSession(['gpo_order_ids' => [$order->id]])
            ->get(route('gpo.show', $order))->assertForbidden();

        $this->withSession(['checkout_owned_order_ids' => [$order->id]])
            ->get(route('gpo.show', $order))->assertRedirect($confirmationUrl);
        $this->get($confirmationUrl)->assertOk()->assertSee('WIFI-PRIVATE-001');
    }

    public function test_checkout_confirmation_never_authenticates_an_unverified_email(): void
    {
        $order = $this->paidOrder('victim@example.test');
        $this->withSession([
            'checkout_owned_order_ids' => [$order->id],
            'checkout_create_account_email' => 'victim@example.test',
            'customer_email' => 'victim@example.test',
        ])->get(URL::signedRoute('store.checkout.confirm', ['order' => $order->id]))
            ->assertOk()
            ->assertSessionMissing('customer_email_verified');

        $this->get(route('account.index'))->assertOk()->assertDontSee('WIFI-PRIVATE-001');
        $this->post(route('account.orders.resend-email', $order))->assertForbidden();
    }

    public function test_otp_verification_still_opens_the_customer_account(): void
    {
        $order = $this->paidOrder('owner@example.test');
        $this->withSession([
            'account_otp_email' => 'owner@example.test',
            'account_otp_code' => hash('sha256', '123456'),
            'account_otp_expires_at' => now()->addMinutes(10)->toIso8601String(),
            'account_otp_attempts' => 0,
        ])->post(route('account.verify'), ['otp' => '123456'])
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('customer_email_verified', true);

        $this->get(route('account.index'))->assertOk()->assertSee('owner@example.test');
        $this->get(route('gpo.show', $order))->assertRedirect();
    }

    public function test_new_checkout_grants_only_its_order_to_the_session(): void
    {
        VoucherPlan::create([
            'slug' => 'diario', 'name' => 'Diário', 'validity_label' => '1 dia',
            'validity_minutes' => 1440, 'speed_label' => '5 Mbps',
            'price_public_aoa' => 350, 'price_reseller_aoa' => 200, 'active' => true,
        ]);

        $this->post(route('store.checkout.process'), [
            'plan_id' => 'diario', 'payment_method' => 'gpo',
            'customer_phone' => '923456789', 'customer_email' => 'victim@example.test',
            'create_account' => '1',
        ])->assertRedirect();

        $order = AutovendaOrder::sole();
        $this->assertContains($order->id, session('checkout_owned_order_ids'));
        $this->assertNull(session('customer_email'));
        $this->assertNull(session('checkout_create_account_email'));
    }

    public function test_family_payment_requires_a_signed_link_and_cannot_be_cancelled_by_a_stranger(): void
    {
        $request = FamilyPlanRequest::create([
            'plan_id' => 'family', 'plan_name' => 'Familiar', 'plan_preco' => 1000,
            'customer_name' => 'Cliente', 'customer_phone' => '923456789',
            'payment_method' => FamilyPlanRequest::METHOD_GPO,
            'status' => FamilyPlanRequest::STATUS_AWAITING_PAYMENT,
        ]);

        $this->get(route('family.payment.gpo', $request->id))->assertForbidden();
        $this->get(route('family.payment.gpo.confirm', $request->id))->assertForbidden();
        $this->post(route('family.payment.gpo.cancel', $request->id))->assertForbidden();
        $this->withSession(['family_gpo_ids' => [$request->id]])
            ->post(route('family.payment.gpo.cancel', $request->id))->assertForbidden();
        $this->assertSame(FamilyPlanRequest::STATUS_AWAITING_PAYMENT, $request->fresh()->status);

        config([
            'services.gpo.frame_token' => 'test-token',
            'services.gpo.frame_token_url' => 'https://emis.example/frameToken',
            'services.gpo.webframe_url' => 'https://emis.example/webframe',
        ]);
        Http::fake(['https://emis.example/frameToken' => Http::response([
            'id' => 'purchase-token', 'timeToLive' => 300000,
        ])]);
        $this->get(URL::signedRoute('family.payment.gpo', ['id' => $request->id]))->assertOk();
        $this->assertContains($request->id, session('family_owned_payment_ids'));
        $this->post(route('family.payment.gpo.cancel', $request->id))->assertRedirect();
        $this->assertSame(FamilyPlanRequest::STATUS_CANCELLED, $request->fresh()->status);
    }

    private function paidOrder(string $email): AutovendaOrder
    {
        return AutovendaOrder::create([
            'plan_id' => 'daily', 'plan_name' => 'Diário', 'quantity' => 1,
            'amount_aoa' => 350, 'currency' => 'AOA',
            'customer_email' => $email, 'customer_phone' => '244923456789',
            'status' => AutovendaOrder::STATUS_PAID,
            'payment_method' => AutovendaOrder::METHOD_GPO,
            'wifi_code' => 'WIFI-PRIVATE-001',
        ]);
    }
}
