<?php

namespace App\Modules\Crianza\Http\Controllers;

use App\Modules\Crianza\Models\Tratamiento;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TratamientoController extends ApiResourceController
{
    protected array $with = ['animal', 'corral', 'camada'];

    protected array $filters = ['animal_id', 'corral_id', 'camada_id', 'tipo'];

    protected function modelClass(): string
    {
        return Tratamiento::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'animal_id' => ['nullable', 'exists:animales,id'],
            'corral_id' => ['nullable', 'exists:corrales,id'],
            'camada_id' => ['nullable', 'exists:camadas,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', 'in:vacuna,desparasitacion,tratamiento,vitamina,otro'],
            'producto' => ['required', 'string', 'max:255'],
            'dosis' => ['nullable', 'string', 'max:255'],
            'costo' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
