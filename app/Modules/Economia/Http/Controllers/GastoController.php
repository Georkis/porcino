<?php

namespace App\Modules\Economia\Http\Controllers;

use App\Modules\Economia\Models\Gasto;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GastoController extends ApiResourceController
{
    protected array $with = ['categoria'];

    protected array $searchable = ['concepto', 'notas'];

    protected array $filters = ['categoria_gasto_id'];

    protected function modelClass(): string
    {
        return Gasto::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'categoria_gasto_id' => ['nullable', 'exists:categorias_gasto,id'],
            'fecha' => ['required', 'date'],
            'concepto' => ['required', 'string', 'max:255'],
            'monto' => ['required', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'notas' => ['nullable', 'string'],
        ];
    }

    protected function transform(array $data, ?Model $model): array
    {
        $data['moneda'] = $data['moneda'] ?? config('granja.moneda.codigo', 'CUP');

        return $data;
    }
}
