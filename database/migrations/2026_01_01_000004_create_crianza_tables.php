<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alimentaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->foreignId('corral_id')->nullable()->constrained('corrales')->nullOnDelete();
            $table->date('fecha');
            $table->string('tipo_alimento');
            $table->decimal('cantidad_kg', 8, 2)->default(0);
            $table->decimal('costo', 12, 2)->default(0);
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->foreignId('corral_id')->nullable()->constrained('corrales')->nullOnDelete();
            $table->date('fecha');
            $table->string('tipo')->default('tratamiento');
            $table->string('producto');
            $table->string('dosis')->nullable();
            $table->decimal('costo', 12, 2)->default(0);
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tratamientos');
        Schema::dropIfExists('alimentaciones');
    }
};
