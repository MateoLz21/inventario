<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_equipo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('evento', [
                'alta', 'edicion', 'entrega', 'devolucion', 'mantenimiento',
                'cambio_pieza', 'pieza_instalada', 'pieza_retirada', 'cambio_estado',
                'transferencia', 'cambio_codigo', 'ticket', 'baja',
            ]);
            $table->text('detalle');
            $table->string('referencia_tipo', 40)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->dateTime('fecha_evento');
            $table->timestamps();

            $table->index(['equipo_id', 'fecha_evento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_equipo');
    }
};
