<?php

namespace App\Modules\Crianza\Http\Controllers;

use App\Modules\Crianza\Models\Alimentacion;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AlimentacionController extends ApiResourceController
{
    protected array $with = ['animal', 'corral', 'camada'];

    protected array $filters = ['animal_id', 'corral_id', 'camada_id', 'tipo_alimento'];

    protected function modelClass(): string
    {
        return Alimentacion::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'animal_id' => ['nullable', 'exists:animales,id'],
            'corral_id' => ['nullable', 'exists:corrales,id'],
            'camada_id' => ['nullable', 'exists:camadas,id'],
            'fecha' => ['required', 'date'],
            'tipo_alimento' => ['required', 'string', 'max:255'],
            'cantidad_kg' => ['required', 'numeric', 'min:0'],
            'costo' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
