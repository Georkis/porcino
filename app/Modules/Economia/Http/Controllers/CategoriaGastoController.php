<?php

namespace App\Modules\Economia\Http\Controllers;

use App\Modules\Economia\Models\CategoriaGasto;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaGastoController extends ApiResourceController
{
    protected array $searchable = ['nombre'];

    protected array $filters = ['tipo'];

    protected function modelClass(): string
    {
        return CategoriaGasto::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('categorias_gasto', 'nombre')->ignore($model?->id)],
            'tipo' => ['required', 'in:fijo,variable'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
