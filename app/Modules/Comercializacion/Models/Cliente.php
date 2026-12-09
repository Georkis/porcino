<?php

namespace App\Modules\Comercializacion\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = ['nombre', 'telefono', 'direccion', 'notas'];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }
}
