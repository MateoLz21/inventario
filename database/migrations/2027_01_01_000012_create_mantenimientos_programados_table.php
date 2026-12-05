<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenimientos_programados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnUpdate()->cascadeOnDelete();
            $table->date('fecha_sugerida');
            $table->date('fecha_programada');
            $table->date('fecha_proxima');
            $table->unsignedTinyInteger('frecuencia_meses');
            $table->boolean('ajustada_manual')->default(false);
            $table->enum('estado', ['pendiente', 'realizado', 'omitido'])->default('pendiente');
            $table->unsignedBigInteger('mantenimiento_id')->nullable();
            $table->string('motivo_cambio', 255)->nullable();
            $table->timestamps();

            $table->index(['equipo_id', 'estado']);
            $table->index('fecha_programada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimientos_programados');
    }
};
