<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            // Con Incoterm EXW la carga se recoge en las instalaciones del
            // proveedor del cliente: acá va esa dirección de recojo.
            $table->text('direccion_proveedor')->nullable()->after('incoterm');
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropColumn('direccion_proveedor');
        });
    }
};
