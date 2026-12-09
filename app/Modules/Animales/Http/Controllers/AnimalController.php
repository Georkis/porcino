<?php

namespace App\Modules\Animales\Http\Controllers;

use App\Modules\Animales\Models\Animal;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnimalController extends ApiResourceController
{
    protected array $with = ['raza', 'corral', 'madre', 'padre'];

    protected array $searchable = ['identificador', 'nombre'];

    protected array $filters = ['estado', 'categoria', 'sexo', 'corral_id', 'raza_id', 'origen', 'camada_id'];

    protected function modelClass(): string
    {
        return Animal::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'identificador' => ['required', 'string', 'max:255', Rule::unique('animales', 'identificador')->ignore($model?->id)],
            'nombre' => ['nullable', 'string', 'max:255'],
            'sexo' => ['required', 'in:macho,hembra'],
            'raza_id' => ['nullable', 'exists:razas,id'],
            'corral_id' => ['nullable', 'exists:corrales,id'],
            'categoria' => ['required', 'in:lechon,destete,engorde,reproductor,reproductora,semental'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'peso_nacimiento' => ['nullable', 'numeric', 'min:0'],
            'origen' => ['required', 'in:nacido,comprado'],
            'madre_id' => ['nullable', 'exists:animales,id', Rule::notIn($model ? [$model->id] : [])],
            'padre_id' => ['nullable', 'exists:animales,id', Rule::notIn($model ? [$model->id] : [])],
            'estado' => ['required', 'in:activo,vendido,muerto,descartado,transferido'],
            'fecha_ingreso' => ['nullable', 'date'],
            'camada_id' => ['nullable', 'exists:camadas,id'],
            'costo_adquisicion' => ['nullable', 'numeric', 'min:0'],
            'fecha_adquisicion' => ['nullable', 'date'],
            'valor_residual' => ['nullable', 'numeric', 'min:0'],
            'vida_util_meses' => ['nullable', 'integer', 'min:1'],
            'fecha_destete' => ['nullable', 'date'],
            'fecha_primera_monta' => ['nullable', 'date'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
