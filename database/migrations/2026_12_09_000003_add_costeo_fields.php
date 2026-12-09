<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('animales', function (Blueprint $table) {
            $table->decimal('costo_adquisicion', 12, 2)->nullable();
            $table->date('fecha_adquisicion')->nullable();
            $table->decimal('valor_residual', 12, 2)->default(0);
            $table->unsignedInteger('vida_util_meses')->nullable();
            $table->date('fecha_destete')->nullable();
            $table->date('fecha_primera_monta')->nullable();
            $table->unsignedBigInteger('camada_id')->nullable()->index();

            $table->index('fecha_adquisicion');
        });

        Schema::table('alimentaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('camada_id')->nullable()->index();
        });

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->unsignedBigInteger('camada_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('alimentaciones', function (Blueprint $table) {
            $table->dropIndex(['camada_id']);
            $table->dropColumn('camada_id');
        });

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropIndex(['camada_id']);
            $table->dropColumn('camada_id');
        });

        Schema::table('animales', function (Blueprint $table) {
            $table->dropIndex(['camada_id']);
            $table->dropIndex(['fecha_adquisicion']);
            $table->dropColumn([
                'costo_adquisicion',
                'fecha_adquisicion',
                'valor_residual',
                'vida_util_meses',
                'fecha_destete',
                'fecha_primera_monta',
                'camada_id',
            ]);
        });
    }
};
