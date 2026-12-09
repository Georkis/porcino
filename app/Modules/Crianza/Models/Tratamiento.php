<?php

namespace App\Modules\Crianza\Models;

use App\Modules\Animales\Models\Animal;
use App\Modules\Catalogos\Models\Corral;
use App\Modules\Reproduccion\Models\Camada;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tratamiento extends Model
{
    protected $table = 'tratamientos';

    protected $fillable = [
        'animal_id', 'corral_id', 'camada_id', 'fecha', 'tipo', 'producto', 'dosis', 'costo', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'costo' => 'decimal:2',
    ];

    protected $appends = ['animal_identificador', 'corral_nombre', 'tipo_label'];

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

    public function getTipoLabelAttribute(): string
    {
        return [
            'vacuna' => 'Vacuna',
            'desparasitacion' => 'Desparasitación',
            'tratamiento' => 'Tratamiento',
            'vitamina' => 'Vitamina',
            'otro' => 'Otro',
        ][$this->tipo] ?? ucfirst($this->tipo);
    }
}
