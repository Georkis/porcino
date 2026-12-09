<?php

namespace App\Modules\Crianza\Http\Controllers;

use App\Modules\Crianza\Models\CompraAlimento;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CompraAlimentoController extends ApiResourceController
{
    protected array $searchable = ['producto', 'proveedor', 'notas'];

    protected array $filters = ['producto'];

    protected function modelClass(): string
    {
        return CompraAlimento::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'fecha' => ['required', 'date'],
            'proveedor' => ['nullable', 'string', 'max:255'],
            'producto' => ['required', 'string', 'max:255'],
            'cantidad_kg' => ['required', 'numeric', 'min:0'],
            'precio_unitario' => ['required', 'numeric', 'min:0'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'notas' => ['nullable', 'string'],
        ];
    }

    protected function transform(array $data, ?Model $model): array
    {
        $data['moneda'] = $data['moneda'] ?? config('granja.moneda.codigo', 'CUP');
        $data['total'] = $data['total'] ?? round((float) $data['cantidad_kg'] * (float) $data['precio_unitario'], 2);

        return $data;
    }
}
