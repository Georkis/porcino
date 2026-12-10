<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Dashboard\Services\InformeService;
use App\Modules\Dashboard\Services\XlsxWriter;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Economia\Models\Ingreso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReporteController extends Controller
{
    public function resumen(Request $request): JsonResponse
    {
        $desde = $request->filled('desde')
            ? Carbon::parse($request->query('desde'))->startOfDay()
            : Carbon::now()->startOfMonth();
        $hasta = $request->filled('hasta')
            ? Carbon::parse($request->query('hasta'))->endOfDay()
            : Carbon::now()->endOfDay();

        $ventas = Venta::where('estado', 'pagada')->whereBetween('fecha', [$desde, $hasta]);
        $totalVentas = (float) (clone $ventas)->sum('total');
        $otrosIngresos = (float) Ingreso::whereBetween('fecha', [$desde, $hasta])->sum('monto');
        $gastos = (float) Gasto::whereBetween('fecha', [$desde, $hasta])->sum('monto');

        $ventasPorTipo = Venta::where('estado', 'pagada')
            ->whereBetween('fecha', [$desde, $hasta])
            ->selectRaw('tipo, count(*) as cantidad, sum(total) as total')
            ->groupBy('tipo')
            ->get();

        $gastosPorCategoria = Gasto::with('categoria')
            ->whereBetween('fecha', [$desde, $hasta])
            ->selectRaw('categoria_gasto_id, count(*) as cantidad, sum(monto) as total')
            ->groupBy('categoria_gasto_id')
            ->get()
            ->map(fn ($row) => [
                'categoria' => $row->categoria?->nombre ?? 'Sin categoría',
                'cantidad' => (int) $row->cantidad,
                'total' => (float) $row->total,
            ]);

        return response()->json([
            'periodo' => [
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'totales' => [
                'ventas' => $totalVentas,
                'otros_ingresos' => $otrosIngresos,
                'ingresos' => $totalVentas + $otrosIngresos,
                'gastos' => $gastos,
                'utilidad' => $totalVentas + $otrosIngresos - $gastos,
            ],
            'ventas_por_tipo' => $ventasPorTipo,
            'gastos_por_categoria' => $gastosPorCategoria,
        ]);
    }

    public function informe(Request $request, string $informe): JsonResponse
    {
        abort_unless(array_key_exists($informe, InformeService::INFORMES), 404, 'El informe solicitado no existe.');

        return response()->json($this->service($request)->obtener($informe));
    }

    public function exportar(Request $request, string $informe): BinaryFileResponse
    {
        abort_unless(array_key_exists($informe, InformeService::INFORMES), 404, 'El informe solicitado no existe.');

        $datos = $this->service($request)->obtener($informe);
        $periodo = trim(collect([$datos['periodo']['desde'], $datos['periodo']['hasta']])->filter()->implode(' a '));

        $meta = [
            'Período: '.($periodo !== '' ? $periodo : 'Todo el historial'),
            'Generado: '.now()->format('d/m/Y H:i'),
            'Moneda: '.$datos['moneda'],
        ];

        $nombre = Str::slug($datos['titulo']).'-'.Str::slug($periodo !== '' ? $periodo : 'todo').'.xlsx';

        return (new XlsxWriter())->descargar($nombre, $datos['titulo'], $meta, $datos['secciones']);
    }

    private function service(Request $request): InformeService
    {
        $datos = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        return InformeService::paraPeriodo(
            $datos['desde'] ?? null,
            $datos['hasta'] ?? null,
        );
    }
}
