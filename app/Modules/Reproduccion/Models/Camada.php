<?php

namespace App\Modules\Reproduccion\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Camada extends Model
{
    protected $table = 'camadas';

    protected $fillable = [
        'parto_id', 'cerda_id', 'servicio_id', 'codigo', 'nacidos_vivos',
        'nacidos_muertos', 'bajas', 'fecha_destete', 'lechones_destetados',
        'peso_promedio_destete', 'notas',
    ];

    protected $casts = [
        'fecha_destete' => 'date',
        'peso_promedio_destete' => 'decimal:2',
        'lechones_destetados' => 'integer',
        'nacidos_vivos' => 'integer',
        'nacidos_muertos' => 'integer',
        'bajas' => 'integer',
    ];

    protected $appends = ['cerda_identificador', 'fecha_parto', 'servicio_fecha', 'verraco_identificador'];

    public function parto(): BelongsTo
    {
        return $this->belongsTo(Parto::class);
    }

    public function cerda(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'cerda_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function lechones(): HasMany
    {
        return $this->hasMany(Animal::class, 'camada_id');
    }

    public function pagosVerraco(): HasMany
    {
        return $this->hasMany(PagoVerraco::class);
    }

    public function getCerdaIdentificadorAttribute(): ?string
    {
        return $this->cerda?->identificador ?? $this->parto?->cerda?->identificador;
    }

    public function getFechaPartoAttribute(): ?string
    {
        return $this->parto?->fecha?->format('Y-m-d');
    }

    public function getServicioFechaAttribute(): ?string
    {
        return $this->servicio?->fecha?->format('Y-m-d');
    }

    public function getVerracoIdentificadorAttribute(): ?string
    {
        return $this->servicio?->verraco?->identificador;
    }
}
