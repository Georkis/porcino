<?php

namespace App\Modules\Comercializacion\Models;

use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'ventas';

    protected $fillable = [
        'cliente_id', 'fecha', 'tipo', 'total', 'estado', 'moneda', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'total' => 'decimal:2',
    ];

    protected $appends = ['cliente_nombre', 'tipo_label', 'estado_label'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(VentaDetalle::class);
    }

    public function getClienteNombreAttribute(): ?string
    {
        return $this->cliente?->nombre;
    }

    public function getTipoLabelAttribute(): string
    {
        return [
            'animal' => 'Animal',
            'carne' => 'Carne',
            'lechon' => 'Lechón',
            'otro' => 'Otro',
        ][$this->tipo] ?? ucfirst($this->tipo);
    }

    public function getEstadoLabelAttribute(): string
    {
        return [
            'pendiente' => 'Pendiente',
            'pagada' => 'Pagada',
            'anulada' => 'Anulada',
        ][$this->estado] ?? ucfirst($this->estado);
    }

    protected function movimientoFinancieroDatos(): ?array
    {
        if ($this->estado !== 'pagada') {
            return null;
        }

        $concepto = 'Venta #'.$this->id;

        if ($this->cliente?->nombre) {
            $concepto .= ' · '.$this->cliente->nombre;
        }

        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'ingreso',
            'categoria' => 'Venta',
            'concepto' => mb_substr($concepto, 0, 250),
            'monto' => (float) $this->total,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
