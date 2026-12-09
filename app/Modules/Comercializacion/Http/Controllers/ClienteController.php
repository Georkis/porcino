<?php

namespace App\Modules\Comercializacion\Http\Controllers;

use App\Modules\Comercializacion\Models\Cliente;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ClienteController extends ApiResourceController
{
    protected array $searchable = ['nombre', 'telefono', 'direccion'];

    protected function modelClass(): string
    {
        return Cliente::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
