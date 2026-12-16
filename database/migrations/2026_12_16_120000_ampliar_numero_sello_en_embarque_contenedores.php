<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('embarque_contenedores', function (Blueprint $table) {
            // Un contenedor puede llevar más de un precinto (ej. "A2149717 /
            // HLK4239134"): con 20 caracteres no entraba y el guardado fallaba.
            $table->string('numero_sello', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('embarque_contenedores', function (Blueprint $table) {
            $table->string('numero_sello', 20)->nullable()->change();
        });
    }
};
