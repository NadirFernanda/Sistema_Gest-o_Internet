<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\MikroTikSite;
use App\Models\PlanTemplate;
use App\Models\Plano;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanoRenewalEditTest extends TestCase
{
    public function test_edit_shows_both_dates_and_preserves_paid_renewal_until_explicitly_changed(): void
    {
        $site = MikroTikSite::create([
            'nome' => 'Site Teste', 'host' => '127.0.0.1', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);
        $cliente = Cliente::create([
            'mikrotik_site_id' => $site->id, 'bi' => 'BI-EDIT', 'nome' => 'Cliente Teste',
            'email' => 'cliente@example.test', 'contato' => '923000003',
        ]);
        $template = PlanTemplate::create([
            'name' => 'Plano Familiar', 'description' => 'Teste', 'preco' => 100,
            'ciclo' => 30, 'estado' => 'Ativo', 'tipo' => 'familiar',
        ]);
        $plano = Plano::create([
            'cliente_id' => $cliente->id, 'template_id' => $template->id,
            'nome' => $template->name, 'descricao' => $template->description,
            'tipo' => 'familiar', 'preco' => 100, 'ciclo' => 30, 'estado' => 'Ativo',
            'data_ativacao' => '2026-03-24', 'proxima_renovacao' => '2027-01-15',
            'mikrotik_username' => '923000003',
        ]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-edit@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate(['name' => 'planos.edit', 'guard_name' => 'web']));
        $admin->assignRole($role);
        $this->actingAs($admin);

        $this->get(route('planos.edit', $plano->id))
            ->assertOk()
            ->assertSee('name="data_ativacao"', false)
            ->assertSee('name="proxima_renovacao"', false)
            ->assertSee('value="2026-03-24"', false)
            ->assertSee('value="2027-01-15"', false);

        $this->putJson(route('planos.update', $plano->id), [
            'data_ativacao' => '2026-04-01',
        ])->assertOk();
        $this->assertSame('2027-01-15', $plano->fresh()->proxima_renovacao->toDateString());

        $this->putJson(route('planos.update', $plano->id), [
            'proxima_renovacao' => '2027-02-15',
        ])->assertOk();
        $this->assertSame('2027-02-15', $plano->fresh()->proxima_renovacao->toDateString());
    }
}
