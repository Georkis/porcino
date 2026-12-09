<?php

namespace App\Modules\Crianza\Models;

use App\Modules\Animales\Models\Animal;
use App\Modules\Catalogos\Models\Corral;
use App\Modules\Reproduccion\Models\Camada;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alimentacion extends Model
{
    protected $table = 'alimentaciones';

    protected $fillable = [
        'animal_id', 'corral_id', 'camada_id', 'fecha', 'tipo_alimento', 'cantidad_kg', 'costo', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'cantidad_kg' => 'decimal:2',
        'costo' => 'decimal:2',
    ];

    protected $appends = ['animal_identificador', 'corral_nombre'];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function corral(): BelongsTo
    {
        return $this->belongsTo(Corral::class);
    }

    public function camada(): BelongsTo
    {
        return $this->belongsTo(Camada::class);
    }

    public function getAnimalIdentificadorAttribute(): ?string
    {
        return $this->animal?->identificador;
    }

    public function getCorralNombreAttribute(): ?string
    {
        return $this->corral?->nombre;
    }
}
