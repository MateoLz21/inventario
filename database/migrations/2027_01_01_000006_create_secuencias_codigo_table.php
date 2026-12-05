<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secuencias_codigo', function (Blueprint $table) {
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('tipo_id')->constrained('tipos_equipo')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedInteger('ultimo_numero')->default(0);
            $table->timestamps();
            $table->primary(['empresa_id', 'tipo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencias_codigo');
    }
};
