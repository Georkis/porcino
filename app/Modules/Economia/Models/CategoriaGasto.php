<?php

namespace App\Modules\Economia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaGasto extends Model
{
    protected $table = 'categorias_gasto';

    protected $fillable = ['nombre', 'tipo', 'descripcion'];

    protected $appends = ['tipo_label'];

    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class);
    }

    public function getTipoLabelAttribute(): string
    {
        return $this->tipo === 'fijo' ? 'Fijo' : 'Variable';
    }
}
