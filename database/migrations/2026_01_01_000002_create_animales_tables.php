<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animales', function (Blueprint $table) {
            $table->id();
            $table->string('identificador')->unique();
            $table->string('nombre')->nullable();
            $table->string('sexo')->default('hembra');
            $table->foreignId('raza_id')->nullable()->constrained('razas')->nullOnDelete();
            $table->foreignId('corral_id')->nullable()->constrained('corrales')->nullOnDelete();
            $table->string('categoria')->default('lechon');
            $table->date('fecha_nacimiento')->nullable();
            $table->decimal('peso_nacimiento', 8, 2)->nullable();
            $table->string('origen')->default('nacido');
            $table->foreignId('madre_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->foreignId('padre_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->string('estado')->default('activo');
            $table->date('fecha_ingreso')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('pesajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animales')->cascadeOnDelete();
            $table->date('fecha');
            $table->decimal('peso', 8, 2);
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesajes');
        Schema::dropIfExists('animales');
    }
};
