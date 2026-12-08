<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('movimiento_entrega_id')->constrained('movimientos')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('movimiento_devolucion_id')->nullable()->constrained('movimientos')->cascadeOnUpdate()->nullOnDelete();
            $table->date('fecha_entrega');
            $table->date('fecha_devolucion')->nullable();
            $table->boolean('acepta_defecto')->default(false);
            $table->string('nota_condicion', 255)->nullable();
            $table->timestamps();

            $table->index(['equipo_id', 'fecha_devolucion']);
            $table->index(['empleado_id', 'fecha_devolucion']);
            $table->index('movimiento_entrega_id');
            $table->index('movimiento_devolucion_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones');
    }
};
