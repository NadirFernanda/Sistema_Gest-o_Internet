<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mikrotik_site_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mikrotik_site_id')->constrained('mikrotik_sites')->cascadeOnDelete();
            $table->primary(['user_id', 'mikrotik_site_id']);
        });

        $role = Role::firstOrCreate(['name' => 'Sócio', 'guard_name' => 'web']);
        $permissions = [
            'clientes.view', 'clientes.create', 'clientes.edit', 'clientes.delete',
            'planos.view', 'planos.create', 'planos.edit', 'planos.delete',
            'cobrancas.view', 'cobrancas.create', 'cobrancas.edit',
            'cobrancas.delete', 'cobrancas.export',
        ];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $role->syncPermissions($permissions);
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_site_user');
    }
};
