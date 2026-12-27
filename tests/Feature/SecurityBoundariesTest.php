<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\MikroTikSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityBoundariesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_lookup_requires_token_and_complete_phone(): void
    {
        config(['app.api_clientes_token' => 'lookup-test-token']);
        Cliente::create([
            'nome' => 'Cliente Privado', 'bi' => 'BI-PRIVATE',
            'email' => 'private@example.test', 'contato' => '+244923456789',
        ]);

        $this->getJson('/api/cliente-lookup?phone=923456789')->assertUnauthorized();
        $this->withHeader('X-API-TOKEN', 'lookup-test-token')
            ->getJson('/api/cliente-lookup?phone=2345678')->assertBadRequest();
        $this->getJson('/api/cliente-lookup?phone=923456789')
            ->assertOk()->assertJsonPath('name', 'Cliente Privado');
    }

    public function test_stock_and_catalog_mutations_require_their_permissions(): void
    {
        $site = MikroTikSite::create([
            'nome' => 'Site Teste', 'host' => '127.0.0.1', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);
        Permission::firstOrCreate(['name' => 'estoque.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'estoque.edit', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'catalogo.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'catalogo.edit', 'guard_name' => 'web']);

        $colaboradorRole = Role::firstOrCreate(['name' => 'Colaborador', 'guard_name' => 'web']);
        $colaboradorRole->givePermissionTo(['estoque.view', 'catalogo.view']);
        $colaborador = User::create([
            'name' => 'Colaborador', 'email' => 'colaborador@example.test', 'password' => 'password',
        ]);
        $colaborador->assignRole($colaboradorRole);
        $colaborador->sites()->attach($site->id);

        $this->actingAs($colaborador)
            ->post(route('estoque_equipamentos.store'), [])->assertForbidden();
        $this->post(route('catalog_equipamentos.store'), [])->assertForbidden();

        $gestorRole = Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        $gestorRole->givePermissionTo(['estoque.edit', 'catalogo.edit']);
        $gestor = User::create([
            'name' => 'Gestor', 'email' => 'gestor@example.test', 'password' => 'password',
        ]);
        $gestor->assignRole($gestorRole);
        $gestor->sites()->attach($site->id);

        $this->actingAs($gestor)->get(route('estoque_equipamentos.create'))->assertOk();
        $this->get(route('catalog_equipamentos.create'))->assertOk();
    }
}
