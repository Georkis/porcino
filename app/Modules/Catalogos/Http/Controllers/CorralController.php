<?php

namespace App\Modules\Catalogos\Http\Controllers;

use App\Modules\Catalogos\Models\Corral;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CorralController extends ApiResourceController
{
    protected array $searchable = ['nombre', 'tipo'];

    protected array $filters = ['tipo', 'activo'];

    protected function modelClass(): string
    {
        return Corral::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('corrales', 'nombre')->ignore($model?->id)],
            'tipo' => ['required', 'in:general,paridera,gestacion,engorde,cuarentena'],
            'capacidad' => ['nullable', 'integer', 'min:0'],
            'activo' => ['boolean'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
