<?php

namespace App\Modules\Catalogos\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Corral extends Model
{
    protected $table = 'corrales';

    protected $fillable = ['nombre', 'tipo', 'capacidad', 'activo', 'notas'];

    protected $casts = [
        'activo' => 'boolean',
        'capacidad' => 'integer',
    ];

    protected $appends = ['tipo_label'];

    public function animales(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    public function getTipoLabelAttribute(): string
    {
        return [
            'general' => 'General',
            'paridera' => 'Paridera',
            'gestacion' => 'Gestación',
            'engorde' => 'Engorde',
            'cuarentena' => 'Cuarentena',
        ][$this->tipo] ?? ucfirst($this->tipo);
    }
}
