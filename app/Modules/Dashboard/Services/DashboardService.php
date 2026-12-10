<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Animales\Models\Animal;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Economia\Models\MovimientoFinanciero;
use App\Modules\Economia\Services\CosteoService;
use App\Modules\Reproduccion\Models\Camada;
use Illuminate\Support\Carbon;

class DashboardService
{
    public function panorama(): array
    {
        $hoy = Carbon::now();
        $costeo = CosteoService::paraPeriodo(null, $hoy->toDateString());

        $dineroInvertido = (float) MovimientoFinanciero::where('tipo', 'egreso')->sum('monto');
        $capitalDisponible = (float) MovimientoFinanciero::query()
            ->selectRaw("COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE -monto END), 0) as neto")
            ->value('neto');

        $gastosAcumulados = (float) Gasto::sum('monto');
        $ingresosVentas = (float) Venta::where('estado', 'pagada')->sum('total');

        $valorReproductoras = (float) Animal::where('estado', 'activo')
            ->whereIn('categoria', ['reproductora', 'reproductor', 'semental'])
            ->get()
            ->sum(fn (Animal $animal) => $costeo->valorContableReproductora($animal, $hoy)['valor_contable']);

        $inventario = $costeo->inventario($hoy);
        $beneficio = $costeo->beneficio(null, $hoy);

        $objetivo = (float) config('granja.comercializacion.peso_objetivo_kg', 45);
        $margen = (float) config('granja.comercializacion.margen_proximo_kg', 5);
        $minimo = max(0, $objetivo - $margen);
        $maximo = $objetivo + $margen;

        $proximos = Animal::with(['raza', 'ultimoPesaje'])
            ->where('estado', 'activo')
            ->get()
            ->filter(function (Animal $animal) use ($minimo, $maximo) {
                $peso = $animal->ultimoPesaje?->peso;

                return $peso !== null && (float) $peso >= $minimo && (float) $peso <= $maximo;
            })
            ->sortBy(fn (Animal $animal) => abs((float) $animal->ultimoPesaje?->peso - $objetivo))
            ->values();

        return [
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'fecha_corte' => $hoy->toDateString(),
            'dinero_invertido' => round($dineroInvertido, 2),
            'gastos_acumulados' => round($gastosAcumulados, 2),
            'ingresos_ventas' => round($ingresosVentas, 2),
            'beneficio_neto' => round((float) $beneficio['beneficio_neto'], 2),
            'valor_contable_reproductoras' => round($valorReproductoras, 2),
            'inventario_animales' => [
                'cantidad' => $inventario['por_categoria'] === []
                    ? 0
                    : (int) collect($inventario['por_categoria'])->sum('cantidad'),
                'valor' => round((float) $inventario['total'], 2),
            ],
            'camadas_activas' => Camada::whereNull('fecha_destete')->count(),
            'animales_proximos_45kg' => [
                'cantidad' => $proximos->count(),
                'peso_objetivo' => $objetivo,
                'margen' => $margen,
                'rango' => [$minimo, $maximo],
                'animales' => $proximos->map(fn (Animal $animal) => [
                    'id' => $animal->id,
                    'identificador' => $animal->identificador,
                    'nombre' => $animal->nombre,
                    'categoria' => $animal->categoria,
                    'categoria_label' => $animal->categoria_label,
                    'raza' => $animal->raza?->nombre,
                    'peso' => round((float) $animal->ultimoPesaje?->peso, 2),
                    'fecha_pesaje' => $animal->ultimoPesaje?->fecha?->toDateString(),
                ])->all(),
            ],
            'capital_disponible' => round($capitalDisponible, 2),
        ];
    }
}
