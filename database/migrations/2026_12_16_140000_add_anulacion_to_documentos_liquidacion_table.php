<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos_liquidacion', function (Blueprint $table) {
            // Un documento anulado no se borra (su número no se reutiliza y
            // queda el registro), pero deja de contar: sus líneas se pueden
            // volver a cobrar y no suma en el Resultado de Operación.
            $table->timestamp('anulado_en')->nullable();
            $table->text('motivo_anulacion')->nullable();
            $table->foreignId('id_empleado_anulador')->nullable()
                ->constrained('empleados', 'id_empleado')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documentos_liquidacion', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_empleado_anulador');
            $table->dropColumn(['anulado_en', 'motivo_anulacion']);
        });
    }
};
