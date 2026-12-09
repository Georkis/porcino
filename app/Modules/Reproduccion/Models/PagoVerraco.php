<?php

namespace App\Modules\Reproduccion\Models;

use App\Modules\Animales\Models\Animal;
use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoVerraco extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'pagos_verraco';

    protected $fillable = [
        'camada_id', 'servicio_id', 'verraco_id', 'animal_id', 'fecha',
        'valor', 'moneda', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'valor' => 'decimal:2',
    ];

    protected $appends = [
        'camada_codigo', 'servicio_fecha', 'verraco_identificador', 'lechon_identificador',
    ];

    public function camada(): BelongsTo
    {
        return $this->belongsTo(Camada::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function verraco(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'verraco_id');
    }

    public function lechon(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id');
    }

    public function getCamadaCodigoAttribute(): ?string
    {
        return $this->camada?->codigo;
    }

    public function getServicioFechaAttribute(): ?string
    {
        return $this->servicio?->fecha?->format('Y-m-d');
    }

    public function getVerracoIdentificadorAttribute(): ?string
    {
        return $this->verraco?->identificador;
    }

    public function getLechonIdentificadorAttribute(): ?string
    {
        return $this->lechon?->identificador;
    }

    protected function movimientoFinancieroDatos(): ?array
    {
        $identificador = $this->lechon?->identificador;

        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'egreso',
            'categoria' => 'Pago de verraco',
            'concepto' => mb_substr('Pago de verraco'.($identificador ? ' · '.$identificador : ''), 0, 250),
            'monto' => (float) $this->valor,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
