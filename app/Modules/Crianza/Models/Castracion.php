<?php

namespace App\Modules\Crianza\Models;

use App\Modules\Animales\Models\Animal;
use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Castracion extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'castraciones';

    protected $fillable = ['animal_id', 'fecha', 'costo', 'moneda', 'notas'];

    protected $casts = [
        'fecha' => 'date',
        'costo' => 'decimal:2',
    ];

    protected $appends = ['animal_identificador'];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function getAnimalIdentificadorAttribute(): ?string
    {
        return $this->animal?->identificador;
    }

    protected function movimientoFinancieroDatos(): ?array
    {
        $identificador = $this->animal?->identificador;

        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'egreso',
            'categoria' => 'Castración',
            'concepto' => mb_substr('Castración'.($identificador ? ' · '.$identificador : ''), 0, 250),
            'monto' => (float) $this->costo,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
