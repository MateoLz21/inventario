<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 16)->unique();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tipo_id')->constrained('tipos_equipo')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 80)->nullable();
            $table->text('caracteristicas')->nullable();
            $table->string('serie', 80)->nullable()->unique();
            $table->enum('modalidad', ['oficina', 'remoto', 'almacen'])->default('oficina');
            $table->enum('estado', ['asignado', 'en_almacen', 'en_mantenimiento', 'descartado'])->default('en_almacen');
            $table->enum('condicion', ['bueno', 'con_defecto', 'inservible'])->default('bueno');
            $table->string('descripcion_defecto', 255)->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('responsable_id')->nullable()->constrained('empleados')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('equipo_padre_id')->nullable()->constrained('equipos')->cascadeOnUpdate()->nullOnDelete();
            $table->boolean('lleva_mantenimiento')->default(false);
            $table->unsignedTinyInteger('frecuencia_meses')->nullable();
            $table->date('fecha_alta');
            $table->date('fecha_baja')->nullable();
            $table->string('motivo_baja', 255)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['estado', 'tipo_id']);
            $table->index('empresa_id');
            $table->index('responsable_id');
            $table->index('equipo_padre_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
