<?php

namespace App\Modules\Economia\Http\Controllers;

use App\Modules\Economia\Models\Ingreso;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class IngresoController extends ApiResourceController
{
    protected array $with = ['venta'];

    protected array $searchable = ['concepto', 'notas'];

    protected function modelClass(): string
    {
        return Ingreso::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'fecha' => ['required', 'date'],
            'concepto' => ['required', 'string', 'max:255'],
            'monto' => ['required', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'venta_id' => ['nullable', 'exists:ventas,id'],
            'notas' => ['nullable', 'string'],
        ];
    }

    protected function transform(array $data, ?Model $model): array
    {
        $data['moneda'] = $data['moneda'] ?? config('granja.moneda.codigo', 'CUP');

        return $data;
    }
}
