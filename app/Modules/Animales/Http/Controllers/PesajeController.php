<?php

namespace App\Modules\Animales\Http\Controllers;

use App\Modules\Animales\Models\Pesaje;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PesajeController extends ApiResourceController
{
    protected array $with = ['animal'];

    protected array $filters = ['animal_id'];

    protected function modelClass(): string
    {
        return Pesaje::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'animal_id' => ['required', 'exists:animales,id'],
            'fecha' => ['required', 'date'],
            'peso' => ['required', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string'],
        ];
    }
}
