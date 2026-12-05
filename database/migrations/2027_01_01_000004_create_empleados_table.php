<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('nombres', 120);
            $table->string('documento', 20)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('domicilio', 200)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
