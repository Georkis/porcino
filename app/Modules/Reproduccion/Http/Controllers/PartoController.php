<?php

namespace App\Modules\Reproduccion\Http\Controllers;

use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Reproduccion\Models\Parto;
use App\Modules\Shared\Http\Controllers\ApiResourceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PartoController extends ApiResourceController
{
    protected array $with = ['cerda', 'gestacion', 'camada'];

    protected array $filters = ['cerda_id', 'gestacion_id'];

    protected function modelClass(): string
    {
        return Parto::class;
    }

    protected function rules(Request $request, ?Model $model = null): array
    {
        return [
            'gestacion_id' => ['nullable', 'exists:gestaciones,id'],
            'cerda_id' => ['required', 'exists:animales,id'],
            'fecha' => ['required', 'date'],
            'lechones_nacidos' => ['required', 'integer', 'min:0'],
            'lechones_vivos' => ['required', 'integer', 'min:0'],
            'lechones_muertos' => ['required', 'integer', 'min:0'],
            'peso_total_camada' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string'],
        ];
    }

    protected function afterSave(Model $record, array $data): void
    {
        if (! empty($data['gestacion_id'])) {
            Gestacion::whereKey($data['gestacion_id'])->update([
                'estado' => 'parida',
                'fecha_parto_real' => $data['fecha'],
            ]);
        }
    }
}
