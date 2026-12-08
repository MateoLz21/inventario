<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimiento_detalle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimiento_id')->constrained('movimientos')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('condicion', ['bueno', 'con_defecto', 'inservible'])->default('bueno');
            $table->text('observacion')->nullable();
            $table->string('codigo_anterior', 16)->nullable();
            $table->string('codigo_nuevo', 16)->nullable();
            $table->timestamps();

            $table->unique(['movimiento_id', 'equipo_id']);
            $table->index('equipo_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_detalle');
    }
};
