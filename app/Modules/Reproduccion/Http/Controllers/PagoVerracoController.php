<?php

namespace App\Modules\Reproduccion\Http\Controllers;

use App\Modules\Reproduccion\Models\PagoVerraco;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PagoVerracoController extends ApiResourceController
{
    protected array $with = ['camada', 'servicio', 'verraco', 'lechon'];

    protected array $filters = ['camada_id', 'servicio_id', 'verraco_id', 'animal_id'];

    protected function modelClass(): string
    {
        return PagoVerraco::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'camada_id' => ['nullable', 'exists:camadas,id'],
            'servicio_id' => ['nullable', 'exists:servicios,id'],
            'verraco_id' => ['nullable', 'exists:animales,id'],
            'animal_id' => ['nullable', 'exists:animales,id'],
            'fecha' => ['required', 'date'],
            'valor' => ['required', 'numeric', 'min:0'],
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
