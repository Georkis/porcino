<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Animales\Models\Animal;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Economia\Models\Ingreso;
use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Reproduccion\Models\Parto;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): JsonResponse
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $finMes = Carbon::now()->endOfMonth();

        $ventasMes = (float) Venta::where('estado', 'pagada')
            ->whereBetween('fecha', [$inicioMes, $finMes])->sum('total');
        $otrosIngresosMes = (float) Ingreso::whereBetween('fecha', [$inicioMes, $finMes])->sum('monto');
        $gastosMes = (float) Gasto::whereBetween('fecha', [$inicioMes, $finMes])->sum('monto');

        $ingresosMes = $ventasMes + $otrosIngresosMes;

        $proximosPartos = Gestacion::with('cerda')
            ->where('estado', 'en_curso')
            ->whereDate('fecha_parto_estimada', '>=', Carbon::today())
            ->orderBy('fecha_parto_estimada')
            ->limit(8)
            ->get();

        return response()->json([
            'panorama' => $dashboard->panorama(),
            'resumen' => [
                'animales_activos' => Animal::where('estado', 'activo')->count(),
                'reproductoras' => Animal::where('estado', 'activo')->where('categoria', 'reproductora')->count(),
                'sementales' => Animal::where('estado', 'activo')->where('sexo', 'macho')
                    ->whereIn('categoria', ['semental', 'reproductor'])->count(),
                'lechones' => Animal::where('estado', 'activo')->where('categoria', 'lechon')->count(),
                'gestaciones_en_curso' => Gestacion::where('estado', 'en_curso')->count(),
                'camadas_por_destetar' => Camada::whereNull('fecha_destete')->count(),
                'partos_mes' => Parto::whereBetween('fecha', [$inicioMes, $finMes])->count(),
                'lechones_vivos_mes' => (int) Parto::whereBetween('fecha', [$inicioMes, $finMes])->sum('lechones_vivos'),
            ],
            'economia' => [
                'moneda' => config('granja.moneda.codigo', 'CUP'),
                'ventas_mes' => $ventasMes,
                'otros_ingresos_mes' => $otrosIngresosMes,
                'ingresos_mes' => $ingresosMes,
                'gastos_mes' => $gastosMes,
                'utilidad_mes' => $ingresosMes - $gastosMes,
            ],
            'animales_por_categoria' => Animal::where('estado', 'activo')
                ->selectRaw('categoria, count(*) as total')
                ->groupBy('categoria')
                ->get()
                ->map(fn ($row) => [
                    'categoria' => $row->categoria,
                    'total' => (int) $row->total,
                ]),
            'proximos_partos' => $proximosPartos,
            'ultimas_ventas' => Venta::with('cliente')->orderByDesc('fecha')->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
