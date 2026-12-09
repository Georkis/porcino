<?php

namespace App\Modules\Reproduccion\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Parto extends Model
{
    protected $table = 'partos';

    protected $fillable = [
        'gestacion_id', 'cerda_id', 'fecha', 'lechones_nacidos', 'lechones_vivos',
        'lechones_muertos', 'peso_total_camada', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'peso_total_camada' => 'decimal:2',
        'lechones_nacidos' => 'integer',
        'lechones_vivos' => 'integer',
        'lechones_muertos' => 'integer',
    ];

    protected $appends = ['cerda_identificador'];

    public function cerda(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'cerda_id');
    }

    public function gestacion(): BelongsTo
    {
        return $this->belongsTo(Gestacion::class);
    }

    public function camada(): HasOne
    {
        return $this->hasOne(Camada::class);
    }

    public function getCerdaIdentificadorAttribute(): ?string
    {
        return $this->cerda?->identificador;
    }
}
