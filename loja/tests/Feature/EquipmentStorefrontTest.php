<?php

namespace Tests\Feature;

use App\Models\EquipmentOrder;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EquipmentStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_merges_category_case_variants_and_filters_both(): void
    {
        Cache::put('sg_equipment_synced', true);

        Product::create(['name' => 'BaseBox', 'price_aoa' => 0, 'stock' => 1, 'category' => 'MikroTik', 'active' => true]);
        Product::create(['name' => 'Router', 'price_aoa' => 5000, 'stock' => 1, 'category' => 'Mikrotik ', 'active' => true]);
        Product::create(['name' => 'Antena', 'price_aoa' => 3000, 'stock' => 1, 'category' => 'Antenas', 'active' => true]);

        $response = $this->get(route('equipment.index'));
        $response->assertOk()->assertSee('BaseBox')->assertSee('Router')->assertSee('Antena');
        $this->assertCount(2, $response->viewData('categories'));

        $filtered = $this->get(route('equipment.index', ['categoria' => 'mikrotik']));
        $filtered->assertOk()->assertSee('BaseBox')->assertSee('Router');
        $this->assertSame(['BaseBox', 'Router'], $filtered->viewData('products')->pluck('name')->all());
    }

    public function test_quote_product_has_no_zero_price_or_payment_claim(): void
    {
        Cache::put('sg_equipment_synced', true);
        $product = Product::create(['name' => 'BaseBox', 'price_aoa' => 0, 'stock' => 1, 'category' => 'MikroTik', 'active' => true]);

        $this->get(route('equipment.show', $product->slug))
            ->assertOk()->assertSee('Pedir orçamento')->assertDontSee('Comprar Agora');

        $cart = [(string) $product->id => [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price_aoa' => 0,
            'quantity' => 1,
            'image_path' => null,
            'order_type' => 'immediate',
        ]];

        $this->withSession(['equipment_cart' => $cart])->get(route('equipment.cart'))
            ->assertOk()->assertSee('Sob consulta')->assertSee('A confirmar')->assertDontSee('>0 Kz</td>', false);

        $this->withSession(['equipment_cart' => $cart])->get(route('equipment.checkout'))
            ->assertOk()->assertSee('Enviar pedido de orçamento')->assertSee('A confirmar')->assertDontSee('>0 Kz</span>', false);

        $this->withSession(['equipment_cart' => $cart])->post(route('equipment.checkout.process'), [
            'customer_name' => 'Cliente Teste',
            'customer_phone' => '923000000',
            'payment_method' => EquipmentOrder::METHOD_CASH,
        ])->assertRedirect();

        $order = EquipmentOrder::firstOrFail();
        $this->get(URL::signedRoute('equipment.confirmation', ['id' => $order->id]))
            ->assertOk()->assertSee('Pedido recebido')->assertSee('A confirmar')->assertDontSee('Total pago');
    }
}
