<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\MikroTikSite;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PanelAuthorizationTest extends TestCase
{
    private function site(string $name): MikroTikSite
    {
        return MikroTikSite::create([
            'nome' => $name, 'host' => '127.0.0.1', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);
    }

    public function test_account_without_role_cannot_use_panel_even_with_assigned_site(): void
    {
        $site = $this->site('Site');
        $user = User::create(['name' => 'Sem papel', 'email' => 'sem-papel@example.test', 'password' => 'password']);
        $user->sites()->attach($site->id);

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->get('/clientes')->assertForbidden();
        $this->get('/cobrancas')->assertForbidden();
        $this->getJson('/internal/clientes')->assertForbidden();
    }

    public function test_non_admin_without_site_cannot_select_or_read_any_site(): void
    {
        $site = $this->site('Site');
        $role = Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        $permission = Permission::firstOrCreate(['name' => 'clientes.view', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::create(['name' => 'Gestor', 'email' => 'sem-site@example.test', 'password' => 'password']);
        $user->assignRole($role);

        $this->assertSame([], $user->availableSiteIds());
        $this->actingAs($user)->get('/clientes')->assertForbidden();
        $this->post('/sites/selecionar', ['site_id' => $site->id])->assertForbidden();
        $this->get('/sites/'.$site->id.'/relatorio')->assertNotFound();
    }

    public function test_assigned_user_needs_each_read_and_action_permission(): void
    {
        $site = $this->site('Site');
        $role = Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate(['name' => 'clientes.view', 'guard_name' => 'web']));
        $user = User::create(['name' => 'Gestor', 'email' => 'leitura@example.test', 'password' => 'password']);
        $user->assignRole($role);
        $user->sites()->attach($site->id);
        $client = Cliente::create([
            'mikrotik_site_id' => $site->id, 'nome' => 'Cliente', 'bi' => 'BI-CLIENTE',
            'email' => 'cliente@example.test', 'contato' => '923000000',
        ]);

        $this->actingAs($user)->get('/clientes')->assertOk();
        $this->getJson('/internal/clientes')->assertOk();
        $this->get('/cobrancas')->assertForbidden();
        $this->get('/planos')->assertForbidden();
        $this->get('/sites/'.$site->id.'/relatorio')->assertForbidden();
        $this->post('/internal/alertas/disparar')->assertForbidden();
        $this->post('/clientes/'.$client->id.'/equipamentos', [])->assertForbidden();
        $this->get('/clientes/'.$client->id.'/ficha/download-send')->assertStatus(405);
    }

    public function test_admin_without_site_assignment_can_bootstrap_sites(): void
    {
        $site = $this->site('Site');
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $user = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password']);
        $user->assignRole($role);

        $this->assertSame([$site->id], $user->availableSiteIds());
    }

    public function test_admin_with_one_assignment_can_see_and_select_every_site(): void
    {
        $firstSite = $this->site('Site Um');
        $secondSite = $this->site('Site Dois');
        Cliente::create([
            'mikrotik_site_id' => $secondSite->id, 'nome' => 'Cliente Dois',
            'bi' => 'BI-DOIS', 'email' => 'dois@example.test', 'contato' => '923000001',
        ]);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-sites@example.test', 'password' => 'password']);
        $admin->assignRole($role);
        $admin->sites()->attach($firstSite->id);

        $this->assertSame([$firstSite->id, $secondSite->id], $admin->availableSiteIds());
        $this->actingAs($admin)->get('/mikrotik')->assertOk()
            ->assertSee('data-name="Site Um"', false)
            ->assertSee('data-name="Site Dois"', false)
            ->assertSee('data-clients="1"', false);
        $this->get('/mikrotik?site_id='.$secondSite->id)->assertOk()
            ->assertSessionHas('active_site_id', $secondSite->id)
            ->assertSee('value="Site Dois"', false);
    }

    public function test_admin_can_choose_any_active_site_when_creating_or_moving_a_client(): void
    {
        $zango = $this->site('Zango Zero');
        $camama = $this->site('Camama');
        $inactive = $this->site('Inactivo');
        $inactive->update(['active' => false]);

        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        foreach (['clientes.create', 'clientes.edit', 'clientes.view'] as $name) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-clients@example.test', 'password' => 'password']);
        $admin->assignRole($role);
        $admin->sites()->attach($zango->id);
        $this->actingAs($admin)->withSession(['active_site_id' => $zango->id]);

        $createPage = $this->get('/clientes/create')->assertOk();
        $this->assertSame([$camama->id, $zango->id], $createPage->viewData('sites')->keys()->all());

        $clientData = [
            'bi_tipo' => 'BI', 'bi_numero' => 'BI-CAMAMA', 'nome' => 'Cliente Camama',
            'email' => 'camama@example.test', 'contato' => '923000002',
            'mikrotik_site_id' => $camama->id,
        ];
        $this->post('/clientes', $clientData)->assertRedirect('/clientes')
            ->assertSessionHas('active_site_id', $camama->id);
        $client = Cliente::withoutGlobalScope('current_site')->where('bi', 'BI-CAMAMA')->firstOrFail();
        $this->assertSame($camama->id, $client->mikrotik_site_id);
        $this->get('/clientes')->assertOk()->assertSee('Cliente Camama');

        $this->get('/clientes/'.$client->id.'/edit')->assertOk()
            ->assertSee('Camama')->assertSee('Zango Zero');
        $this->put('/clientes/'.$client->id, ['mikrotik_site_id' => $zango->id])
            ->assertRedirect('/clientes/'.$client->id)
            ->assertSessionHas('active_site_id', $zango->id);
        $this->assertSame($zango->id, $client->fresh()->mikrotik_site_id);

        $this->post('/clientes', array_merge($clientData, [
            'bi_numero' => 'BI-INACTIVO', 'mikrotik_site_id' => $inactive->id,
        ]))
            ->assertSessionHasErrors('mikrotik_site_id');
    }

    public function test_manager_must_select_a_site_before_creating_a_client_there(): void
    {
        $zango = $this->site('Zango Zero');
        $camama = $this->site('Camama');
        $role = Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate(['name' => 'clientes.create', 'guard_name' => 'web']));
        $manager = User::create(['name' => 'Gestor', 'email' => 'manager-sites@example.test', 'password' => 'password']);
        $manager->assignRole($role);
        $manager->sites()->attach([$zango->id, $camama->id]);
        $this->actingAs($manager)->withSession(['active_site_id' => $zango->id]);

        $this->assertSame([$zango->id], $this->get('/clientes/create')->assertOk()->viewData('sites')->keys()->all());
        $this->post('/clientes', ['mikrotik_site_id' => $camama->id])->assertForbidden();
    }

    public function test_admin_cannot_create_non_admin_account_without_site_assignment(): void
    {
        $site = $this->site('Site');
        $adminRole = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => 'users.create', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-create@example.test', 'password' => 'password']);
        $admin->assignRole($adminRole);

        $payload = [
            'name' => 'Gestor', 'email' => 'novo-gestor@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'Gestor',
        ];

        $this->actingAs($admin)->post('/admin/users', $payload)->assertSessionHasErrors('site_ids');
        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
        $this->post('/admin/users', $payload + ['site_ids' => [$site->id]])->assertRedirect();
        $this->assertSame([$site->id], User::where('email', $payload['email'])->firstOrFail()->allowedSiteIds());
    }
}
