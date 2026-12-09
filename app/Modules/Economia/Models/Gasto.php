<?php

namespace App\Modules\Economia\Models;

use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gasto extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'gastos';

    protected $fillable = ['categoria_gasto_id', 'fecha', 'concepto', 'monto', 'moneda', 'notas'];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    protected $appends = ['categoria_nombre'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaGasto::class, 'categoria_gasto_id');
    }

    public function getCategoriaNombreAttribute(): ?string
    {
        return $this->categoria?->nombre;
    }

    protected function movimientoFinancieroDatos(): ?array
    {
        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'egreso',
            'categoria' => mb_substr($this->categoria?->nombre ?? 'Gasto', 0, 100),
            'concepto' => mb_substr('Gasto: '.$this->concepto, 0, 250),
            'monto' => (float) $this->monto,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
