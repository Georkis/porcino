<?php

namespace App\Modules\Catalogos\Http\Controllers;

use App\Modules\Catalogos\Models\Raza;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RazaController extends ApiResourceController
{
    protected array $searchable = ['nombre', 'descripcion'];

    protected function modelClass(): string
    {
        return Raza::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('razas', 'nombre')->ignore($model?->id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
