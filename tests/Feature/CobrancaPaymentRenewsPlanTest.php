<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cobranca;
use App\Models\MikroTikSite;
use App\Models\Plano;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CobrancaPaymentRenewsPlanTest extends TestCase
{
    public function test_paying_an_existing_charge_renews_the_selected_plan_only(): void
    {
        $site = MikroTikSite::create([
            'nome' => 'Site Teste', 'host' => '127.0.0.1', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);
        $cliente = Cliente::create([
            'mikrotik_site_id' => $site->id, 'bi' => 'BI-PAGAMENTO', 'nome' => 'Cliente Teste',
            'email' => 'sem-email-valido', 'contato' => '923000004',
        ]);
        $planos = collect(['A' => 5, 'B' => 20])->mapWithKeys(function ($dias, $nome) use ($cliente) {
            $plano = Plano::create([
                'cliente_id' => $cliente->id, 'nome' => 'Plano '.$nome,
                'descricao' => 'Teste', 'tipo' => 'familiar', 'preco' => 100,
                'ciclo' => 30, 'estado' => 'Ativo',
                'data_ativacao' => today()->subDays(10)->toDateString(),
                'proxima_renovacao' => today()->addDays($dias)->toDateString(),
            ]);
            return [$nome => $plano];
        });
        $cobranca = Cobranca::create([
            'cliente_id' => $cliente->id, 'descricao' => 'Mensalidade', 'valor' => 100,
            'data_vencimento' => today()->addDays(5)->toDateString(), 'status' => 'pendente',
        ]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-pagamento@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate(['name' => 'cobrancas.edit', 'guard_name' => 'web']));
        $admin->assignRole($role);
        $this->actingAs($admin);

        $this->put(route('cobrancas.update', $cobranca->id), [
            'cliente_id' => $cliente->id,
            'plano_id' => $planos['B']->id,
            'descricao' => 'Mensalidade',
            'valor' => 100,
            'data_vencimento' => today()->addDays(5)->toDateString(),
            'data_pagamento' => today()->toDateString(),
            'status' => 'pago',
        ])->assertRedirect(route('cobrancas.index'));

        $this->assertSame($planos['B']->id, $cobranca->fresh()->plano_id);
        $this->assertSame(today()->addDays(5)->toDateString(), $planos['A']->fresh()->proxima_renovacao->toDateString());
        $this->assertSame(today()->addDays(50)->toDateString(), $planos['B']->fresh()->proxima_renovacao->toDateString());

        $outraCobranca = Cobranca::create([
            'cliente_id' => $cliente->id, 'descricao' => 'Outra mensalidade', 'valor' => 100,
            'data_vencimento' => today()->toDateString(), 'status' => 'pendente',
        ]);
        $this->put(route('cobrancas.update', $outraCobranca->id), [
            'cliente_id' => $cliente->id,
            'descricao' => 'Outra mensalidade',
            'valor' => 100,
            'data_vencimento' => today()->toDateString(),
            'data_pagamento' => today()->toDateString(),
            'status' => 'pago',
        ])->assertSessionHasErrors('plano_id');

        $this->assertSame('pendente', $outraCobranca->fresh()->status);
        $this->assertSame(today()->addDays(5)->toDateString(), $planos['A']->fresh()->proxima_renovacao->toDateString());
        $this->assertSame(today()->addDays(50)->toDateString(), $planos['B']->fresh()->proxima_renovacao->toDateString());
    }
}
