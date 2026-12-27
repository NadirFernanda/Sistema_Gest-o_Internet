<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $grants = [
            'Administrador' => ['clientes.view', 'planos.view', 'cobrancas.view', 'relatorios.view'],
            'Gestor' => ['clientes.view', 'planos.view', 'cobrancas.view', 'relatorios.view'],
            'Colaborador' => ['clientes.view', 'planos.view', 'cobrancas.view', 'relatorios.view'],
            'Sócio' => ['clientes.view', 'planos.view', 'cobrancas.view', 'relatorios.view'],
        ];

        foreach (array_unique(array_merge(...array_values($grants))) as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach ($grants as $roleName => $permissions) {
            Role::where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep grants that may already be in use by existing accounts.
    }
};
