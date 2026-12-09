<?php

namespace App\Modules\Reproduccion\Http\Controllers;

use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CamadaController extends ApiResourceController
{
    protected array $with = ['parto.cerda'];

    protected array $filters = ['parto_id'];

    protected function modelClass(): string
    {
        return Camada::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'parto_id' => ['required', 'exists:partos,id'],
            'codigo' => ['required', 'string', 'max:255'],
            'fecha_destete' => ['nullable', 'date'],
            'lechones_destetados' => ['nullable', 'integer', 'min:0'],
            'peso_promedio_destete' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
