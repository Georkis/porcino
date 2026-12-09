<?php

namespace App\Modules\Economia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MovimientoFinanciero extends Model
{
    protected $table = 'movimientos_financieros';

    protected $fillable = [
        'fecha', 'tipo', 'categoria', 'concepto', 'monto', 'moneda',
        'origen_type', 'origen_id', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    protected $appends = ['tipo_label'];

    public function origen(): MorphTo
    {
        return $this->morphTo();
    }

    public function getTipoLabelAttribute(): string
    {
        return $this->tipo === 'ingreso' ? 'Ingreso' : 'Egreso';
    }
}
