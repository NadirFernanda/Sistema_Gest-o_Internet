<?php

namespace Tests\Feature;

use App\Models\MikroTikSite;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MikroTikSiteUniquenessTest extends TestCase
{
    private function siteData(string $name): array
    {
        return [
            'nome' => $name,
            'host' => '127.0.0.1',
            'port' => 8728,
            'username' => 'admin',
            'password' => 'test-secret',
            'default_profile' => 'default',
        ];
    }

    public function test_duplicate_site_name_is_rejected_on_create_and_update(): void
    {
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $admin = User::create(['name' => 'Admin', 'email' => 'site-admin@example.test', 'password' => 'password']);
        $admin->assignRole($role);
        $this->actingAs($admin);

        $this->post('/mikrotik/sites', $this->siteData('Camama'))->assertRedirect();
        $this->post('/mikrotik/sites', $this->siteData(' camama '))->assertSessionHasErrors('nome');
        $this->assertSame(1, MikroTikSite::withoutGlobalScope('current_site')->count());

        $otherSite = MikroTikSite::create($this->siteData('Zango'));
        $this->withSession(['active_site_id' => $otherSite->id])
            ->put('/mikrotik/sites/'.$otherSite->id, $this->siteData('CAMAMA'))
            ->assertSessionHasErrors('nome');
        $this->assertSame('Zango', $otherSite->fresh()->nome);
    }

    public function test_database_rejects_duplicate_site_name_even_without_form_validation(): void
    {
        MikroTikSite::create($this->siteData('Camama'));

        $this->expectException(UniqueConstraintViolationException::class);
        MikroTikSite::create($this->siteData(' CAMAMA '));
    }
}
