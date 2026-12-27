<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Clientes
            'clientes.view', 'clientes.create', 'clientes.edit', 'clientes.delete',
            // Planos
            'planos.view', 'planos.create', 'planos.edit', 'planos.delete',
            // Usuários
            'users.view', 'users.create', 'users.edit', 'users.delete',
            // Cobranças
            'cobrancas.view', 'cobrancas.create', 'cobrancas.edit', 'cobrancas.delete', 'cobrancas.export',
            // Estoque
            'estoque.view', 'estoque.edit', 'estoque.delete',
            // Catálogo de venda
            'catalogo.view', 'catalogo.edit', 'catalogo.delete',
            // Relatórios
            'relatorios.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Assign permissions to roles
        $admin = Role::firstWhere('name', 'Administrador');
        $gestor = Role::firstWhere('name', 'Gestor');
        $colab = Role::firstWhere('name', 'Colaborador');
        $socio = Role::firstWhere('name', 'Sócio');

        if ($admin) {
            $admin->givePermissionTo($permissions);
        }

        if ($gestor) {
            $gestorPerms = [
                'clientes.view','clientes.create','clientes.edit',
                'planos.view','planos.create','planos.edit',
                'cobrancas.view','cobrancas.create','cobrancas.edit','cobrancas.export',
                'catalogo.view','catalogo.edit',
                'relatorios.view',
            ];
            $gestor->givePermissionTo($gestorPerms);
        }

        if ($colab) {
            $colabPerms = [
                'clientes.view','clientes.create',
                'planos.view',
                'cobrancas.view','cobrancas.create',
                'estoque.view',
                'catalogo.view',
            ];
            $colab->givePermissionTo($colabPerms);
        }

        if ($socio) {
            $socio->syncPermissions(array_values(array_filter($permissions, fn ($permission) =>
                !str_starts_with($permission, 'users.') &&
                !str_starts_with($permission, 'estoque.') &&
                !str_starts_with($permission, 'catalogo.') &&
                $permission !== 'relatorios.view'
            )));
        }
    }
}
