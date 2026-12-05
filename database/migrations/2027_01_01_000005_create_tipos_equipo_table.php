<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_equipo', function (Blueprint $table) {
            $table->id();
            $table->string('prefijo', 3)->unique();
            $table->string('nombre', 60);
            $table->enum('categoria', ['computo', 'periferico', 'energia', 'red', 'otro']);
            $table->boolean('es_periferico')->default(false);
            $table->enum('formato_ticket', ['pequeno', 'grande'])->default('grande');
            $table->boolean('lleva_mantenimiento')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_equipo');
    }
};
