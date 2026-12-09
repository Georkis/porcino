<?php

namespace App\Modules\Crianza\Models;

use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;

class CompraAlimento extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'compras_alimentos';

    protected $fillable = [
        'fecha', 'proveedor', 'producto', 'cantidad_kg', 'precio_unitario',
        'total', 'moneda', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'cantidad_kg' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    protected function movimientoFinancieroDatos(): ?array
    {
        $concepto = 'Compra: '.$this->producto;

        if ($this->proveedor) {
            $concepto .= ' · '.$this->proveedor;
        }

        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'egreso',
            'categoria' => 'Compra de alimentos',
            'concepto' => mb_substr($concepto, 0, 250),
            'monto' => (float) $this->total,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
