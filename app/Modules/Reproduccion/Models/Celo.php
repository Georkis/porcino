<?php

namespace App\Modules\Reproduccion\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Celo extends Model
{
    protected $table = 'celos';

    protected $fillable = ['cerda_id', 'fecha_inicio', 'fecha_fin', 'detectado_por', 'notas'];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    protected $appends = ['cerda_identificador'];

    public function cerda(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'cerda_id');
    }

    public function getCerdaIdentificadorAttribute(): ?string
    {
        return $this->cerda?->identificador;
    }
}
