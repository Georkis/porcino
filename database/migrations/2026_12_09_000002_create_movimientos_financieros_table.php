<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_financieros', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index();
            $table->string('tipo', 10)->index();
            $table->string('categoria', 100)->index();
            $table->string('concepto');
            $table->decimal('monto', 12, 2)->default(0);
            $table->string('moneda', 10)->default('CUP');
            $table->string('origen_type', 100)->nullable();
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->unique(['origen_type', 'origen_id']);
        });

        $now = now();
        $movimientos = [];

        foreach (DB::table('ventas')->where('estado', 'pagada')->where('total', '>', 0)->orderBy('id')->get() as $venta) {
            $movimientos[] = [
                'fecha' => $venta->fecha,
                'tipo' => 'ingreso',
                'categoria' => 'Venta',
                'concepto' => Str::limit('Venta #'.$venta->id, 250),
                'monto' => $venta->total,
                'moneda' => $venta->moneda ?: 'CUP',
                'origen_type' => 'App\Modules\Comercializacion\Models\Venta',
                'origen_id' => $venta->id,
                'notas' => $venta->notas,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (DB::table('ingresos')->where('monto', '>', 0)->orderBy('id')->get() as $ingreso) {
            $movimientos[] = [
                'fecha' => $ingreso->fecha,
                'tipo' => 'ingreso',
                'categoria' => 'Ingreso',
                'concepto' => Str::limit('Ingreso: '.$ingreso->concepto, 250),
                'monto' => $ingreso->monto,
                'moneda' => $ingreso->moneda ?: 'CUP',
                'origen_type' => 'App\Modules\Economia\Models\Ingreso',
                'origen_id' => $ingreso->id,
                'notas' => $ingreso->notas,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $gastos = DB::table('gastos')
            ->leftJoin('categorias_gasto', 'categorias_gasto.id', '=', 'gastos.categoria_gasto_id')
            ->select('gastos.*', 'categorias_gasto.nombre as categoria_nombre')
            ->where('gastos.monto', '>', 0)
            ->orderBy('gastos.id')
            ->get();

        foreach ($gastos as $gasto) {
            $movimientos[] = [
                'fecha' => $gasto->fecha,
                'tipo' => 'egreso',
                'categoria' => Str::limit($gasto->categoria_nombre ?: 'Gasto', 100),
                'concepto' => Str::limit('Gasto: '.$gasto->concepto, 250),
                'monto' => $gasto->monto,
                'moneda' => $gasto->moneda ?: 'CUP',
                'origen_type' => 'App\Modules\Economia\Models\Gasto',
                'origen_id' => $gasto->id,
                'notas' => $gasto->notas,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($movimientos, 500) as $chunk) {
            DB::table('movimientos_financieros')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_financieros');
    }
};
