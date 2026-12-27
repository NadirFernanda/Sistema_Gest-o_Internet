<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cobranca;
use App\Models\ClienteEquipamento;
use App\Models\EstoqueEquipamento;
use App\Models\MikroTikSite;
use App\Models\Pagamento;
use App\Models\Plano;
use App\Models\PlanTemplate;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SocioSiteIsolationTest extends TestCase
{
    private function site(string $name): MikroTikSite
    {
        return MikroTikSite::create([
            'nome' => $name, 'host' => '127.0.0.1', 'password' => 'test-secret',
            'port' => 8728, 'username' => 'admin', 'default_profile' => 'default',
        ]);
    }

    private function client(MikroTikSite $site, string $name): Cliente
    {
        return Cliente::create([
            'mikrotik_site_id' => $site->id, 'bi' => 'BI-'.$name, 'nome' => $name,
            'email' => strtolower($name).'@example.test', 'contato' => '923000000',
        ]);
    }

    private function plan(Cliente $client, string $name): Plano
    {
        return Plano::create([
            'cliente_id' => $client->id, 'nome' => $name,
            'descricao' => $name, 'preco' => 10, 'ciclo' => 30,
            'tipo' => 'familiar', 'estado' => 'Ativo',
            'data_ativacao' => now()->toDateString(),
        ]);
    }

    public function test_partner_only_sees_assigned_site_data_and_cannot_use_foreign_ids(): void
    {
        $ownSite = $this->site('Site Próprio');
        $otherSite = $this->site('Site Alheio');
        $ownClient = $this->client($ownSite, 'Proprio');
        $otherClient = $this->client($otherSite, 'Alheio');
        $ownPlan = $this->plan($ownClient, 'Plano Próprio');
        $otherPlan = $this->plan($otherClient, 'Plano Alheio');
        $otherBill = Cobranca::create([
            'cliente_id' => $otherClient->id, 'plano_id' => $otherPlan->id,
            'descricao' => 'Cobrança Alheia', 'valor' => 10, 'data_vencimento' => now(), 'status' => 'pendente',
        ]);
        $partner = User::create(['name' => 'Sócio', 'email' => 'socio@example.test', 'password' => 'password']);
        $partner->assignRole('Sócio');
        $partner->sites()->attach($ownSite->id);
        $this->actingAs($partner);

        $this->get('/dashboard')->assertRedirect('/sites/'.$ownSite->id.'/relatorio');
        $this->assertSame([$ownSite->id], MikroTikSite::pluck('id')->all());
        $this->assertSame([$ownClient->id], Cliente::pluck('id')->all());
        $this->assertSame([$ownPlan->id], Plano::pluck('id')->all());
        $this->assertSame([], Cobranca::pluck('id')->all());

        $this->getJson('/internal/clientes')->assertOk()
            ->assertSee('Proprio')->assertDontSee('Alheio');
        $this->getJson('/internal/planos?busca=Alheio')->assertOk()->assertDontSee('Plano Alheio');
        $this->get('/mikrotik')->assertOk()->assertSee('Site Próprio')->assertDontSee('Site Alheio');
        $this->get('/cobrancas')->assertOk()->assertDontSee('Cobrança Alheia');
        $this->get('/planos/create')->assertOk();
        $this->get('/clientes/create')->assertOk();
        $this->get('/clientes/'.$otherClient->id)->assertNotFound();
        $this->get('/planos/'.$otherPlan->id)->assertNotFound();
        $this->get('/cobrancas/'.$otherBill->id)->assertNotFound();
        $this->get('/mikrotik/sites/'.$otherSite->id.'/edit')->assertNotFound();
        $this->get('/mikrotik?site_id='.$otherSite->id)->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->post('/mikrotik/run-sync')->assertForbidden();
        $this->post('/clientes', ['mikrotik_site_id' => $otherSite->id])->assertForbidden();
        $this->post('/planos', ['cliente_id' => $otherClient->id])->assertForbidden();
        $this->post('/cobrancas', ['cliente_id' => $ownClient->id, 'plano_id' => $otherPlan->id])->assertForbidden();
        $this->put('/clientes/'.$ownClient->id, ['mikrotik_site_id' => $otherSite->id])->assertForbidden();
    }

    public function test_admin_assigns_and_updates_partner_sites(): void
    {
        $firstSite = $this->site('Site Um');
        $secondSite = $this->site('Site Dois');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        foreach (['users.create', 'users.edit'] as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        $admin->assignRole($role);
        $this->actingAs($admin);

        $payload = [
            'name' => 'Novo Sócio', 'email' => 'novo@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'Sócio',
        ];
        $this->post('/admin/users', $payload)->assertSessionHasErrors('site_ids');
        $this->post('/admin/users', $payload + ['site_ids' => [$firstSite->id]])->assertRedirect();

        $partner = User::where('email', 'novo@example.test')->firstOrFail();
        $this->assertTrue($partner->isSocio());
        $this->assertSame([$firstSite->id], $partner->allowedSiteIds());

        $this->put('/admin/users/'.$partner->id, [
            'name' => $partner->name, 'email' => $partner->email,
            'role' => 'Sócio', 'site_ids' => [$secondSite->id],
        ])->assertRedirect();
        $this->assertSame([$secondSite->id], $partner->allowedSiteIds());

        Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        $this->post('/admin/users', [
            'name' => 'Gestor Site Dois', 'email' => 'gestor-site@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'Gestor', 'site_ids' => [$secondSite->id],
        ])->assertRedirect();
        $manager = User::where('email', 'gestor-site@example.test')->firstOrFail();
        $this->assertSame([$secondSite->id], $manager->availableSiteIds());
    }

    public function test_partner_template_counts_do_not_reuse_global_cache(): void
    {
        $ownSite = $this->site('Site Um');
        $otherSite = $this->site('Site Dois');
        $template = PlanTemplate::create(['name' => 'Plano', 'preco' => 10, 'ciclo' => 30]);
        foreach ([$ownSite, $otherSite] as $site) {
            $plan = $this->plan($this->client($site, 'Cliente'.$site->id), 'Plano');
            $plan->template_id = $template->id;
            $plan->save();
        }
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-cache@example.test', 'password' => 'password']);
        $adminRole = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => 'planos.view', 'guard_name' => 'web']));
        $admin->assignRole($adminRole);
        $partner = User::create(['name' => 'Sócio', 'email' => 'partner-cache@example.test', 'password' => 'password']);
        $partner->assignRole('Sócio');
        $partner->sites()->attach($ownSite->id);

        $this->actingAs($admin)->getJson('/plan-templates-list-json')
            ->assertOk()->assertJsonPath('0.template_active_clients_count', 1);
        $this->actingAs($partner)->getJson('/plan-templates-list-json')
            ->assertOk()->assertJsonPath('0.template_active_clients_count', 1);
    }

    public function test_partner_manages_and_exports_one_selected_site_at_a_time(): void
    {
        $firstSite = $this->site('Primeiro Site');
        $secondSite = $this->site('Segundo Site');
        $foreignSite = $this->site('Site Não Atribuído');
        $firstClient = $this->client($firstSite, 'ClientePrimeiro');
        $secondClient = $this->client($secondSite, 'ClienteSegundo');
        $this->plan($firstClient, 'Plano Primeiro');
        $this->plan($secondClient, 'Plano Segundo');
        Cobranca::create([
            'cliente_id' => $firstClient->id, 'descricao' => 'Cobrança Primeira',
            'valor' => 100, 'data_vencimento' => now(), 'status' => 'pago',
        ]);
        Cobranca::create([
            'cliente_id' => $secondClient->id, 'descricao' => 'Cobrança Segunda',
            'valor' => 200, 'data_vencimento' => now(), 'status' => 'pendente',
        ]);
        $partner = User::create(['name' => 'Sócio', 'email' => 'multi@example.test', 'password' => 'password']);
        $partner->assignRole('Sócio');
        $partner->sites()->attach([$firstSite->id, $secondSite->id]);
        $this->actingAs($partner);

        $this->getJson('/internal/clientes')->assertOk()
            ->assertSee('ClientePrimeiro')->assertDontSee('ClienteSegundo');
        $this->get('/sites/'.$firstSite->id.'/relatorio')->assertOk()
            ->assertSee('Plano Primeiro')->assertSee('Cobrança Primeira')
            ->assertSee('Histórico de pagamentos')
            ->assertDontSee('Plano Segundo')->assertDontSee('Cobrança Segunda');
        $this->get('/sites/'.$secondSite->id.'/relatorio')->assertNotFound();
        $this->get('/mikrotik/export-pdf?site_id='.$secondSite->id)->assertForbidden();
        $this->get('/clientes?site_id='.$secondSite->id)->assertForbidden();
        $this->post('/sites/selecionar', ['site_id' => $foreignSite->id])->assertForbidden();

        $this->post('/sites/selecionar', ['site_id' => $secondSite->id])->assertRedirect('/sites/'.$secondSite->id.'/relatorio');
        $this->getJson('/internal/clientes')->assertOk()
            ->assertSee('ClienteSegundo')->assertDontSee('ClientePrimeiro');
        $this->get('/sites/'.$secondSite->id.'/relatorio')->assertOk()
            ->assertSee('Plano Segundo')->assertSee('Cobrança Segunda')
            ->assertDontSee('Plano Primeiro')->assertDontSee('Cobrança Primeira');
        $this->get('/sites/'.$firstSite->id.'/relatorio')->assertNotFound();
        $this->get('/mikrotik/export-excel?site_id='.$firstSite->id)->assertForbidden();
        $excel = $this->get('/sites/'.$secondSite->id.'/relatorio/excel');
        $excel->assertOk()->assertDownload('relatorio_site_'.$secondSite->id.'_'.now()->format('Y-m-d').'.xlsx');
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($excel->baseResponse->getFile()->getPathname()));
        $content = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === 'xl/sharedStrings.xml' || str_starts_with($name, 'xl/worksheets/sheet')) {
                $content .= $zip->getFromIndex($i);
            }
        }
        $zip->close();
        $this->assertStringContainsString('ClienteSegundo', $content);
        $this->assertStringNotContainsString('ClientePrimeiro', $content);
        $this->get('/sites/'.$secondSite->id.'/relatorio/pdf')->assertOk()
            ->assertDownload('relatorio_site_'.$secondSite->id.'_'.now()->format('Y-m-d').'.pdf');
    }

    public function test_mikrotik_export_requires_a_single_site_even_for_admin(): void
    {
        $firstSite = $this->site('Site Um');
        $secondSite = $this->site('Site Dois');
        $this->plan($this->client($firstSite, 'ClienteUm'), 'Plano Um');
        $this->plan($this->client($secondSite, 'ClienteDois'), 'Plano Dois');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-report@example.test', 'password' => 'password']);
        $admin->assignRole(Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']));
        $this->actingAs($admin);

        $this->get('/mikrotik/export-excel?site_id='.$secondSite->id)->assertForbidden();
        $excel = $this->get('/mikrotik/export-excel?site_id='.$firstSite->id);
        $excel->assertOk()->assertDownload('mikrotik_site_'.$firstSite->id.'_'.now()->format('Y-m-d').'.xlsx');
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($excel->baseResponse->getFile()->getPathname()));
        $content = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === 'xl/sharedStrings.xml' || str_starts_with($name, 'xl/worksheets/sheet')) {
                $content .= $zip->getFromIndex($i);
            }
        }
        $zip->close();
        $this->assertStringContainsString('ClienteUm', $content);
        $this->assertStringNotContainsString('ClienteDois', $content);
    }

    public function test_partner_exports_payment_history_only_for_the_selected_site(): void
    {
        $ownSite = $this->site('Site Próprio');
        $otherSite = $this->site('Site Alheio');
        $ownClient = $this->client($ownSite, 'ClientePagador');
        $otherClient = $this->client($otherSite, 'ClienteAlheio');

        $onlineCharge = Cobranca::create([
            'cliente_id' => $ownClient->id, 'descricao' => 'Pagamento online',
            'valor' => 100, 'data_vencimento' => now(), 'data_pagamento' => now(), 'status' => 'pago',
        ]);
        Pagamento::create([
            'cobranca_id' => $onlineCharge->id, 'merchant_transaction_id' => 'OWNAPPROVED001',
            'valor' => 100, 'telefone' => '923000000', 'status' => 'aprovado',
            'processado_em' => now(),
        ]);
        Cobranca::create([
            'cliente_id' => $ownClient->id, 'descricao' => 'Pagamento manual',
            'valor' => 200, 'data_vencimento' => now(), 'status' => 'pago',
        ]);
        $failedCharge = Cobranca::create([
            'cliente_id' => $ownClient->id, 'descricao' => 'Tentativa recusada',
            'valor' => 50, 'data_vencimento' => now(), 'status' => 'pendente',
        ]);
        Pagamento::create([
            'cobranca_id' => $failedCharge->id, 'merchant_transaction_id' => 'OWNREJECTED001',
            'valor' => 50, 'telefone' => '923000000', 'status' => 'recusado',
            'processado_em' => now(),
        ]);
        $foreignCharge = Cobranca::create([
            'cliente_id' => $otherClient->id, 'descricao' => 'Pagamento alheio',
            'valor' => 999, 'data_vencimento' => now(), 'status' => 'pago',
        ]);
        Pagamento::create([
            'cobranca_id' => $foreignCharge->id, 'merchant_transaction_id' => 'FOREIGNPAY001',
            'valor' => 999, 'telefone' => '923000001', 'status' => 'aprovado',
            'processado_em' => now(),
        ]);

        $partner = User::create(['name' => 'Sócio', 'email' => 'partner-payments@example.test', 'password' => 'password']);
        $partner->assignRole(Role::firstOrCreate(['name' => 'Sócio', 'guard_name' => 'web']));
        $partner->sites()->attach($ownSite->id);
        $this->actingAs($partner);

        $this->get('/pagamentos/cobranca/'.$onlineCharge->id.'/iniciar')->assertNotFound();

        $this->get('/sites/'.$ownSite->id.'/pagamentos')->assertOk()
            ->assertSee('ClientePagador')->assertSee('OWNAPPROVED001')
            ->assertSee('Registo manual')->assertSee('Recusado')
            ->assertSee('300,00 Kz')->assertSee('Sem data')
            ->assertDontSee('ClienteAlheio')->assertDontSee('FOREIGNPAY001');
        $this->get('/sites/'.$otherSite->id.'/pagamentos')->assertNotFound();
        $this->get('/sites/'.$otherSite->id.'/pagamentos/pdf')->assertNotFound();
        $this->get('/sites/'.$otherSite->id.'/pagamentos/excel')->assertNotFound();

        $excel = $this->get('/sites/'.$ownSite->id.'/pagamentos/excel');
        $excel->assertOk()->assertDownload('historico_pagamentos_site_'.$ownSite->id.'_'.now()->format('Y-m-d').'.xlsx');
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($excel->baseResponse->getFile()->getPathname()));
        $content = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === 'xl/sharedStrings.xml' || str_starts_with($name, 'xl/worksheets/sheet')) {
                $content .= $zip->getFromIndex($i);
            }
        }
        $zip->close();
        $this->assertStringContainsString('OWNAPPROVED001', $content);
        $this->assertStringContainsString('Registo manual', $content);
        $this->assertStringNotContainsString('FOREIGNPAY001', $content);

        $this->get('/sites/'.$ownSite->id.'/pagamentos/pdf')->assertOk()
            ->assertDownload('historico_pagamentos_site_'.$ownSite->id.'_'.now()->format('Y-m-d').'.pdf');
    }

    public function test_other_roles_also_use_one_site_at_a_time(): void
    {
        $firstSite = $this->site('Site Um');
        $secondSite = $this->site('Site Dois');
        $firstClient = $this->client($firstSite, 'ClienteUm');
        $secondClient = $this->client($secondSite, 'ClienteDois');
        $otherBill = Cobranca::create([
            'cliente_id' => $secondClient->id, 'descricao' => 'Segunda', 'valor' => 20,
            'data_vencimento' => now(), 'status' => 'pendente',
        ]);
        $stock = EstoqueEquipamento::create(['nome' => 'Router', 'quantidade' => 3]);
        $otherLink = ClienteEquipamento::create([
            'cliente_id' => $secondClient->id, 'estoque_equipamento_id' => $stock->id,
            'quantidade' => 1, 'status' => 'emprestado',
        ]);
        $manager = User::create(['name' => 'Gestor', 'email' => 'gestor@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Gestor', 'guard_name' => 'web']);
        foreach (['clientes.view', 'planos.view', 'relatorios.view'] as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        $manager->assignRole($role);
        $manager->sites()->attach([$firstSite->id, $secondSite->id]);
        $this->actingAs($manager);

        $this->get('/dashboard')->assertOk()->assertSee('SGAW — Painel Principal');
        $this->getJson('/internal/clientes')->assertOk()
            ->assertSee('ClienteUm')->assertDontSee('ClienteDois');
        $this->get('/clientes/'.$secondClient->id)->assertNotFound();
        $this->get('/sites/'.$secondSite->id.'/relatorio')->assertNotFound();
        $this->get('/pagamentos/cobranca/'.$otherBill->id.'/iniciar')->assertNotFound();
        $this->get('/clientes/'.$firstClient->id.'/vincular-equipamento/'.$otherLink->id.'/editar')->assertNotFound();
        $this->get('/relatorios-gerais')->assertRedirect('/sites/'.$firstSite->id.'/relatorio');
        $this->get('/relatorios-gerais/download/diario')->assertForbidden();

        $this->post('/sites/selecionar', ['site_id' => $secondSite->id])->assertRedirect('/sites/'.$secondSite->id.'/relatorio');
        $this->getJson('/internal/clientes')->assertOk()
            ->assertSee('ClienteDois')->assertDontSee('ClienteUm');
        $this->get('/clientes/'.$firstClient->id)->assertNotFound();
        $this->get('/sites/'.$secondSite->id.'/relatorio')->assertOk();

        $manager->sites()->sync([$secondSite->id]);
        $this->post('/sites/selecionar', ['site_id' => $firstSite->id])->assertForbidden();
    }

    public function test_admin_can_assign_legacy_clients_and_new_clients_use_active_site(): void
    {
        $site = $this->site('Site Principal');
        $legacy = Cliente::create([
            'bi' => 'LEGACY-1', 'nome' => 'ClienteAntigo',
            'email' => 'antigo@example.test', 'contato' => '923000001',
        ]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-legacy@example.test', 'password' => 'password']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        foreach (['clientes.create', 'clientes.view', 'relatorios.view'] as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        $admin->assignRole($role);
        $this->actingAs($admin);

        $this->getJson('/internal/clientes')->assertOk()->assertDontSee('ClienteAntigo');
        $this->get('/admin/clientes-sem-site')->assertOk()->assertSee('ClienteAntigo');
        $this->post('/admin/clientes-sem-site/'.$legacy->id, ['site_id' => $site->id])->assertRedirect();
        $this->get('/sites/'.$site->id.'/relatorio')->assertOk()->assertSee('ClienteAntigo');

        $this->post('/clientes', [
            'bi_tipo' => 'BI', 'bi_numero' => 'NOVO-1', 'nome' => 'ClienteNovo',
            'email' => 'novo-cliente@example.test', 'contato' => '923000002',
        ])->assertRedirect();
        $this->assertSame($site->id, Cliente::where('nome', 'ClienteNovo')->firstOrFail()->mikrotik_site_id);
    }
}
