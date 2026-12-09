<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('camadas', function (Blueprint $table) {
            $table->unsignedBigInteger('cerda_id')->nullable();
            $table->unsignedBigInteger('servicio_id')->nullable();
            $table->unsignedInteger('nacidos_vivos')->default(0);
            $table->unsignedInteger('nacidos_muertos')->default(0);
            $table->unsignedInteger('bajas')->default(0);
            $table->index('cerda_id');
            $table->index('servicio_id');
        });

        Schema::create('compras_alimentos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('proveedor')->nullable();
            $table->string('producto');
            $table->decimal('cantidad_kg', 8, 2)->default(0);
            $table->decimal('precio_unitario', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('moneda', 10)->default('CUP');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index('fecha');
            $table->index('producto');
        });

        Schema::create('castraciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->date('fecha');
            $table->decimal('costo', 12, 2)->default(0);
            $table->string('moneda', 10)->default('CUP');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index('fecha');
        });

        Schema::create('pagos_verraco', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camada_id')->nullable()->constrained('camadas')->nullOnDelete();
            $table->foreignId('servicio_id')->nullable()->constrained('servicios')->nullOnDelete();
            $table->foreignId('verraco_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animales')->nullOnDelete();
            $table->date('fecha');
            $table->decimal('valor', 12, 2)->default(0);
            $table->string('moneda', 10)->default('CUP');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_verraco');
        Schema::dropIfExists('castraciones');
        Schema::dropIfExists('compras_alimentos');

        Schema::table('camadas', function (Blueprint $table) {
            $table->dropIndex(['cerda_id']);
            $table->dropIndex(['servicio_id']);
            $table->dropColumn(['cerda_id', 'servicio_id', 'nacidos_vivos', 'nacidos_muertos', 'bajas']);
        });
    }
};
