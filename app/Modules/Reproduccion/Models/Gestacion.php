<?php

namespace App\Modules\Reproduccion\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Gestacion extends Model
{
    protected $table = 'gestaciones';

    protected $fillable = [
        'cerda_id', 'servicio_id', 'fecha_inicio', 'fecha_parto_estimada',
        'fecha_parto_real', 'estado', 'notas',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_parto_estimada' => 'date',
        'fecha_parto_real' => 'date',
    ];

    protected $appends = ['cerda_identificador', 'estado_label', 'dias_gestacion'];

    public function cerda(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'cerda_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function parto(): HasOne
    {
        return $this->hasOne(Parto::class);
    }

    public function getCerdaIdentificadorAttribute(): ?string
    {
        return $this->cerda?->identificador;
    }

    public function getEstadoLabelAttribute(): string
    {
        return [
            'en_curso' => 'En curso',
            'parida' => 'Parida',
            'abortada' => 'Abortada',
        ][$this->estado] ?? ucfirst($this->estado);
    }

    public function getDiasGestacionAttribute(): ?int
    {
        if (! $this->fecha_inicio) {
            return null;
        }

        $fin = $this->fecha_parto_real ?? now();

        return (int) $this->fecha_inicio->diffInDays($fin);
    }
}
