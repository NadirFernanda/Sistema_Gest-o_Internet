<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const INDEX_NAME = 'mikrotik_sites_nome_normalizado_unique';

    public function up(): void
    {
        $duplicate = DB::table('mikrotik_sites')
            ->selectRaw('LOWER(TRIM(nome)) AS nome_normalizado')
            ->groupByRaw('LOWER(TRIM(nome))')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate) {
            throw new RuntimeException('Existem sites MikroTik com nomes duplicados. Resolva-os antes de aplicar esta migração.');
        }

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX '.self::INDEX_NAME.' ON mikrotik_sites (LOWER(TRIM(nome)))');
        } else {
            Schema::table('mikrotik_sites', function (Blueprint $table) {
                $table->unique('nome', self::INDEX_NAME);
            });
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS '.self::INDEX_NAME);
        } else {
            Schema::table('mikrotik_sites', function (Blueprint $table) {
                $table->dropUnique(self::INDEX_NAME);
            });
        }
    }
};
