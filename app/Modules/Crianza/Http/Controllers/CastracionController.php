<?php

namespace App\Modules\Crianza\Http\Controllers;

use App\Modules\Crianza\Models\Castracion;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CastracionController extends ApiResourceController
{
    protected array $with = ['animal.camada'];

    protected array $filters = ['animal_id'];

    protected function modelClass(): string
    {
        return Castracion::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'animal_id' => ['required', 'exists:animales,id'],
            'fecha' => ['required', 'date'],
            'costo' => ['required', 'numeric', 'min:0'],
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
