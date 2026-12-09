<?php

namespace App\Modules\Reproduccion\Http\Controllers;

use App\Modules\Reproduccion\Models\Celo;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CeloController extends ApiResourceController
{
    protected array $with = ['cerda'];

    protected array $filters = ['cerda_id'];

    protected function modelClass(): string
    {
        return Celo::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'cerda_id' => ['required', 'exists:animales,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'detectado_por' => ['nullable', 'string', 'max:255'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
