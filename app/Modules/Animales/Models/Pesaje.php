<?php

namespace App\Modules\Animales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pesaje extends Model
{
    protected $table = 'pesajes';

    protected $fillable = ['animal_id', 'fecha', 'peso', 'notas'];

    protected $casts = [
        'fecha' => 'date',
        'peso' => 'decimal:2',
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
}
