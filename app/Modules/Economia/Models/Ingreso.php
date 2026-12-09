<?php

namespace App\Modules\Economia\Models;

use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ingreso extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'ingresos';

    protected $fillable = ['fecha', 'concepto', 'monto', 'moneda', 'venta_id', 'notas'];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    protected function movimientoFinancieroDatos(): ?array
    {
        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'ingreso',
            'categoria' => 'Ingreso',
            'concepto' => mb_substr($this->concepto, 0, 250),
            'monto' => (float) $this->monto,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
