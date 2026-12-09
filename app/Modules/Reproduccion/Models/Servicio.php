<?php

namespace App\Modules\Reproduccion\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Servicio extends Model
{
    protected $table = 'servicios';

    protected $fillable = ['cerda_id', 'verraco_id', 'tipo', 'fecha', 'resultado', 'notas'];

    protected $casts = ['fecha' => 'date'];

    protected $appends = [
        'cerda_identificador', 'verraco_identificador', 'tipo_label', 'resultado_label',
    ];

    public function cerda(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'cerda_id');
    }

    public function verraco(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'verraco_id');
    }

    public function gestacion(): HasOne
    {
        return $this->hasOne(Gestacion::class);
    }

    public function getCerdaIdentificadorAttribute(): ?string
    {
        return $this->cerda?->identificador;
    }

    public function getVerracoIdentificadorAttribute(): ?string
    {
        return $this->verraco?->identificador;
    }

    public function getTipoLabelAttribute(): string
    {
        return $this->tipo === 'artificial' ? 'Inseminación artificial' : 'Monta natural';
    }

    public function getResultadoLabelAttribute(): string
    {
        return [
            'pendiente' => 'Pendiente',
            'gestante' => 'Gestante',
            'vacia' => 'Vacía',
        ][$this->resultado] ?? ucfirst($this->resultado);
    }
}
