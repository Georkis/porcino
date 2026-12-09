<?php

namespace App\Modules\Economia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Animales\Models\Animal;
use App\Modules\Economia\Services\CosteoService;
use App\Modules\Reproduccion\Models\Camada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CostoController extends Controller
{
    public function resumen(Request $request): JsonResponse
    {
        $service = $this->service($request);

        return response()->json($service->resumen());
    }

    public function reproductora(Request $request, int $id): JsonResponse
    {
        $animal = Animal::findOrFail($id);
        $service = $this->service($request);

        abort_unless(in_array($animal->categoria, ['reproductora', 'reproductor', 'semental'], true), 422, 'El animal no es una reproductora o semental.');

        return response()->json([
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $service->periodo(),
            'data' => $service->desgloseReproductora($animal),
        ]);
    }

    public function camada(Request $request, int $id): JsonResponse
    {
        $camada = Camada::with(['parto', 'cerda', 'servicio.verraco'])->findOrFail($id);
        $service = $this->service($request);

        return response()->json([
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $service->periodo(),
            'data' => $service->desgloseCamada($camada),
        ]);
    }

    public function animal(Request $request, int $id): JsonResponse
    {
        $animal = Animal::findOrFail($id);
        $service = $this->service($request);

        return response()->json([
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $service->periodo(),
            'data' => $service->desgloseAnimal($animal),
        ]);
    }

    public function flujoCaja(Request $request): JsonResponse
    {
        $service = $this->service($request);

        return response()->json([
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $service->periodo(),
            'data' => $service->flujoCaja(),
        ]);
    }

    public function inventario(Request $request): JsonResponse
    {
        $service = $this->service($request);

        return response()->json([
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $service->periodo(),
            'data' => $service->inventario($request->filled('fecha') ? Carbon::parse($request->query('fecha')) : null),
        ]);
    }

    public function recuperacion(Request $request): JsonResponse
    {
        $service = $this->service($request);

        return response()->json([
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $service->periodo(),
            'data' => $service->recuperacion(),
        ]);
    }

    private function service(Request $request): CosteoService
    {
        return CosteoService::paraPeriodo(
            $request->query('desde'),
            $request->query('hasta'),
        );
    }
}
