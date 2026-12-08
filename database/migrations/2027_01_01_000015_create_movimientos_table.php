<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->enum('tipo', ['entrega', 'devolucion', 'traslado', 'transferencia']);
            $table->date('fecha');
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('empresa_destino_id')->nullable()->constrained('empresas')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('empleado_id')->nullable()->constrained('empleados')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->cascadeOnUpdate()->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->boolean('acta_firmada')->default(false);
            $table->date('fecha_firma')->nullable();
            $table->string('archivo_fisico', 150)->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'tipo', 'fecha']);
            $table->index(['empleado_id', 'fecha']);
            $table->index('acta_firmada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
