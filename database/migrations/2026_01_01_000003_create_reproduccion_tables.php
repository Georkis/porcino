<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cerda_id')->constrained('animales')->cascadeOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->string('detectado_por')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cerda_id')->constrained('animales')->cascadeOnDelete();
            $table->foreignId('verraco_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->string('tipo')->default('natural');
            $table->date('fecha');
            $table->string('resultado')->default('pendiente');
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('gestaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cerda_id')->constrained('animales')->cascadeOnDelete();
            $table->foreignId('servicio_id')->nullable()->constrained('servicios')->nullOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_parto_estimada');
            $table->date('fecha_parto_real')->nullable();
            $table->string('estado')->default('en_curso');
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('partos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gestacion_id')->nullable()->constrained('gestaciones')->nullOnDelete();
            $table->foreignId('cerda_id')->constrained('animales')->cascadeOnDelete();
            $table->date('fecha');
            $table->unsignedInteger('lechones_nacidos')->default(0);
            $table->unsignedInteger('lechones_vivos')->default(0);
            $table->unsignedInteger('lechones_muertos')->default(0);
            $table->decimal('peso_total_camada', 8, 2)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('camadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parto_id')->constrained('partos')->cascadeOnDelete();
            $table->string('codigo');
            $table->date('fecha_destete')->nullable();
            $table->unsignedInteger('lechones_destetados')->nullable();
            $table->decimal('peso_promedio_destete', 8, 2)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camadas');
        Schema::dropIfExists('partos');
        Schema::dropIfExists('gestaciones');
        Schema::dropIfExists('servicios');
        Schema::dropIfExists('celos');
    }
};
