<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\MikroTikSite;
use App\Models\Plano;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanosListFilterTest extends TestCase
{
    public function test_active_plans_are_listed_first_and_state_filter_searches_the_full_query(): void
    {
        $site = MikroTikSite::create([
            'nome' => 'Site Teste', 'host' => '127.0.0.1', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);

        $expiredClient = Cliente::create([
            'mikrotik_site_id' => $site->id, 'bi' => 'BI-ALFA', 'nome' => 'Alfa',
            'email' => 'alfa@example.test', 'contato' => '923000000',
        ]);
        $activeClient = Cliente::create([
            'mikrotik_site_id' => $site->id, 'bi' => 'BI-ZETA', 'nome' => 'Zeta',
            'email' => 'zeta@example.test', 'contato' => '923000001',
        ]);

        $expired = Plano::create([
            'cliente_id' => $expiredClient->id, 'nome' => 'Plano Antigo',
            'descricao' => 'Plano de Alfa', 'tipo' => 'familiar', 'preco' => 10,
            'ciclo' => 30, 'estado' => 'Suspenso',
            'data_ativacao' => now()->subDays(50)->toDateString(),
            'proxima_renovacao' => now()->subDays(20)->toDateString(),
        ]);
        $active = Plano::create([
            'cliente_id' => $activeClient->id, 'nome' => 'Plano Atual',
            'descricao' => 'Plano de Zeta', 'tipo' => 'familiar', 'preco' => 10,
            'ciclo' => 30, 'estado' => 'Ativo',
            'data_ativacao' => now()->toDateString(),
            'proxima_renovacao' => now()->addDays(20)->toDateString(),
        ]);
        $legacyActive = Plano::create([
            'cliente_id' => $activeClient->id, 'nome' => 'Plano Legado',
            'descricao' => 'Plano de Zeta', 'tipo' => 'familiar', 'preco' => 10,
            'ciclo' => 30, 'estado' => 'Activo',
            'data_ativacao' => now()->toDateString(),
            'proxima_renovacao' => now()->addDays(30)->toDateString(),
        ]);

        $admin = User::create(['name' => 'Admin', 'email' => 'admin-plans@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate(['name' => 'planos.view', 'guard_name' => 'web']));
        $admin->assignRole($role);
        $this->actingAs($admin);

        $this->getJson('/planos-json?limit=1')->assertOk()->assertJsonPath('0.id', $active->id);

        $response = $this->getJson('/planos-json?estado=Ativo&limit=200')->assertOk();
        $this->assertEqualsCanonicalizing([$active->id, $legacyActive->id], array_column($response->json(), 'id'));

        $this->getJson('/planos-json?estado=Ativo&busca=Alfa')->assertOk()->assertExactJson([]);
        $this->getJson('/planos-json?estado=Suspenso&busca=Alfa')->assertOk()->assertJsonPath('0.id', $expired->id);
    }

    public function test_all_plan_states_are_reachable_through_filters_and_pagination(): void
    {
        $site = MikroTikSite::create([
            'nome' => 'Site Estados', 'host' => '127.0.0.2', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);
        $cliente = Cliente::create([
            'mikrotik_site_id' => $site->id, 'bi' => 'BI-ESTADOS', 'nome' => 'Cliente Estados',
            'email' => 'estados@example.test', 'contato' => '923000002',
        ]);
        $admin = User::create(['name' => 'Admin Estados', 'email' => 'admin-estados@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate(['name' => 'planos.view', 'guard_name' => 'web']));
        $admin->assignRole($role);
        $this->actingAs($admin);

        $states = ['Ativo', 'Activo', 'Em aviso', 'Suspenso', 'Cancelado', 'Site', 'Agente Autorizado'];
        $ids = [];
        foreach ($states as $index => $state) {
            $plano = Plano::create([
                'cliente_id' => $cliente->id, 'nome' => 'Plano Estado '.$index,
                'descricao' => 'Teste de estado', 'tipo' => 'familiar', 'preco' => 10,
                'ciclo' => 30, 'estado' => $state,
                'data_ativacao' => today()->subDays(20)->toDateString(),
                'proxima_renovacao' => today()->addDays($index === 0 ? -10 : 10)->toDateString(),
            ]);
            $ids[$state] = $plano->id;
        }

        $allIds = [];
        for ($page = 1; $page <= 4; $page++) {
            $response = $this->getJson('/planos-json?limit=2&page='.$page)->assertOk();
            array_push($allIds, ...array_column($response->json(), 'id'));
        }
        $this->assertEqualsCanonicalizing(array_values($ids), $allIds);

        $this->assertEqualsCanonicalizing(
            [$ids['Ativo'], $ids['Activo']],
            array_column($this->getJson('/planos-json?estado=Ativo&limit=2')->assertOk()->json(), 'id')
        );
        foreach (array_slice($states, 2) as $state) {
            $this->getJson('/planos-json?estado='.rawurlencode($state))
                ->assertOk()
                ->assertJsonPath('0.id', $ids[$state]);
        }
        $this->getJson('/planos-json?estado=Ativo')
            ->assertOk()
            ->assertJsonPath('0.diasRestantes', -10)
            ->assertJsonPath('0.dataRenovacao', today()->subDays(10)->toDateString());

        Plano::create([
            'cliente_id' => $cliente->id, 'nome' => 'Plano sem data de renovação',
            'descricao' => 'Teste de data', 'tipo' => 'familiar', 'preco' => 10,
            'ciclo' => 30, 'estado' => 'Em aviso',
            'data_ativacao' => today()->toDateString(),
        ]);
        $this->getJson('/planos-json?busca=Plano sem data de renovação')
            ->assertOk()
            ->assertJsonPath('0.diasRestantes', 30)
            ->assertJsonPath('0.dataRenovacao', today()->addDays(30)->toDateString());
    }
}
