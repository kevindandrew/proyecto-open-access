<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El concepto de un gasto de destino ya no es una lista fija
        // (Arancel / Impuesto / Tasa / Otro): sale de los Costos Extra de
        // Configuración, que tienen hasta 100 caracteres. Los gastos ya
        // cargados conservan su concepto.
        DB::statement('ALTER TABLE gastos_destino DROP CONSTRAINT IF EXISTS gastos_destino_concepto_check');

        Schema::table('gastos_destino', function (Blueprint $table) {
            $table->string('concepto', 100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('gastos_destino', function (Blueprint $table) {
            $table->string('concepto', 20)->change();
        });

        DB::statement("ALTER TABLE gastos_destino ADD CONSTRAINT gastos_destino_concepto_check CHECK (concepto IN ('Arancel','Impuesto','Tasa','Otro'))");
    }
};
