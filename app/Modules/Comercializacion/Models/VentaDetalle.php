<?php

namespace App\Modules\Comercializacion\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentaDetalle extends Model
{
    protected $table = 'venta_detalles';

    protected $fillable = [
        'venta_id', 'animal_id', 'descripcion', 'cantidad', 'peso_kg',
        'precio_unitario', 'subtotal',
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        'peso_kg' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    protected $appends = ['animal_identificador'];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function getAnimalIdentificadorAttribute(): ?string
    {
        return $this->animal?->identificador;
    }
}
