<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglas_mantenimiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_id')->constrained('tipos_equipo')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('modalidad', ['oficina', 'remoto', 'almacen']);
            $table->unsignedTinyInteger('frecuencia_meses');
            $table->timestamps();
            $table->unique(['tipo_id', 'modalidad']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_mantenimiento');
    }
};
