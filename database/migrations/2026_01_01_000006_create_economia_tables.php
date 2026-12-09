<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_gasto', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('tipo')->default('variable');
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_gasto_id')->nullable()->constrained('categorias_gasto')->nullOnDelete();
            $table->date('fecha');
            $table->string('concepto');
            $table->decimal('monto', 12, 2)->default(0);
            $table->string('moneda', 10)->default('CUP');
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('ingresos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('concepto');
            $table->decimal('monto', 12, 2)->default(0);
            $table->string('moneda', 10)->default('CUP');
            $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingresos');
        Schema::dropIfExists('gastos');
        Schema::dropIfExists('categorias_gasto');
    }
};
