<?php

namespace App\Modules\Catalogos\Models;

use App\Modules\Animales\Models\Animal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Raza extends Model
{
    protected $table = 'razas';

    protected $fillable = ['nombre', 'descripcion'];

    public function animales(): HasMany
    {
        return $this->hasMany(Animal::class);
    }
}
