<?php

namespace App\Modules\Reproduccion\Http\Controllers;

use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GestacionController extends ApiResourceController
{
    protected array $with = ['cerda', 'servicio'];

    protected array $filters = ['cerda_id', 'estado'];

    protected function modelClass(): string
    {
        return Gestacion::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'cerda_id' => ['required', 'exists:animales,id'],
            'servicio_id' => ['nullable', 'exists:servicios,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_parto_estimada' => ['nullable', 'date', 'after:fecha_inicio'],
            'fecha_parto_real' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'estado' => ['required', 'in:en_curso,parida,abortada'],
            'notas' => ['nullable', 'string'],
        ];
    }

    protected function transform(array $data, ?Model $model): array
    {
        if (empty($data['fecha_parto_estimada']) && ! empty($data['fecha_inicio'])) {
            $dias = (int) config('granja.reproduccion.dias_gestacion', 114);
            $data['fecha_parto_estimada'] = Carbon::parse($data['fecha_inicio'])->addDays($dias)->toDateString();
        }

        return $data;
    }
}
