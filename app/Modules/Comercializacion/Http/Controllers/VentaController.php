<?php

namespace App\Modules\Comercializacion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Animales\Models\Animal;
use App\Modules\Comercializacion\Models\Venta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Venta::query()->with(['cliente', 'detalles.animal']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('notas', 'like', "%{$search}%")
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$search}%"));
            });
        }

        foreach (['tipo', 'estado', 'cliente_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        if ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->query('desde'));
        }

        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->query('hasta'));
        }

        return response()->json(['data' => $query->orderByDesc('fecha')->orderByDesc('id')->get()]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => Venta::with(['cliente', 'detalles.animal'])->findOrFail($id)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateSale($request);

        $venta = DB::transaction(function () use ($data) {
            $venta = Venta::create($this->parentData($data, true));
            $this->syncDetalles($venta, $data['detalles'] ?? []);
            $venta->update(['total' => $venta->detalles()->sum('subtotal')]);
            $this->syncAnimales($venta);

            return $venta;
        });

        return response()->json([
            'data' => $venta->fresh(['cliente', 'detalles.animal']),
            'message' => 'Venta registrada correctamente.',
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $venta = Venta::findOrFail($id);
        $data = $this->validateSale($request);

        DB::transaction(function () use ($venta, $data) {
            $venta->update($this->parentData($data, false));
            if (array_key_exists('detalles', $data)) {
                $venta->detalles()->delete();
                $this->syncDetalles($venta, $data['detalles'] ?? []);
            }
            $venta->update(['total' => $venta->detalles()->sum('subtotal')]);
            $this->syncAnimales($venta);
        });

        return response()->json([
            'data' => $venta->fresh(['cliente', 'detalles.animal']),
            'message' => 'Venta actualizada correctamente.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        Venta::findOrFail($id)->delete();

        return response()->json(['message' => 'Venta eliminada correctamente.']);
    }

    protected function validateSale(Request $request): array
    {
        return $request->validate([
            'cliente_id' => ['nullable', 'exists:clientes,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', 'in:animal,carne,lechon,otro'],
            'estado' => ['required', 'in:pendiente,pagada,anulada'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'notas' => ['nullable', 'string'],
            'detalles' => ['sometimes', 'array'],
            'detalles.*.animal_id' => ['nullable', 'exists:animales,id'],
            'detalles.*.descripcion' => ['required_with:detalles', 'string', 'max:255'],
            'detalles.*.cantidad' => ['nullable', 'numeric', 'min:0'],
            'detalles.*.peso_kg' => ['nullable', 'numeric', 'min:0'],
            'detalles.*.precio_unitario' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    protected function parentData(array $data, bool $creating): array
    {
        return [
            'cliente_id' => $data['cliente_id'] ?? null,
            'fecha' => $data['fecha'],
            'tipo' => $data['tipo'],
            'estado' => $data['estado'],
            'moneda' => $data['moneda'] ?? config('granja.moneda.codigo', 'CUP'),
            'notas' => $data['notas'] ?? null,
        ];
    }

    protected function syncDetalles(Venta $venta, array $detalles): void
    {
        foreach ($detalles as $detalle) {
            $cantidad = (float) ($detalle['cantidad'] ?? 1);
            $precio = (float) ($detalle['precio_unitario'] ?? 0);

            $venta->detalles()->create([
                'animal_id' => $detalle['animal_id'] ?? null,
                'descripcion' => $detalle['descripcion'],
                'cantidad' => $cantidad,
                'peso_kg' => $detalle['peso_kg'] ?? null,
                'precio_unitario' => $precio,
                'subtotal' => round($cantidad * $precio, 2),
            ]);
        }
    }

    protected function syncAnimales(Venta $venta): void
    {
        if ($venta->estado !== 'pagada') {
            return;
        }

        $animalIds = $venta->detalles()->whereNotNull('animal_id')->pluck('animal_id');
        Animal::whereIn('id', $animalIds)->update(['estado' => 'vendido']);
    }
}
