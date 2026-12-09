<?php

namespace App\Modules\Reproduccion\Http\Controllers;

use App\Modules\Reproduccion\Models\Servicio;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ServicioController extends ApiResourceController
{
    protected array $with = ['cerda', 'verraco'];

    protected array $filters = ['cerda_id', 'verraco_id', 'tipo', 'resultado'];

    protected function modelClass(): string
    {
        return Servicio::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'cerda_id' => ['required', 'exists:animales,id'],
            'verraco_id' => ['nullable', 'exists:animales,id', 'different:cerda_id'],
            'tipo' => ['required', 'in:natural,artificial'],
            'fecha' => ['required', 'date'],
            'resultado' => ['required', 'in:pendiente,gestante,vacia'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
