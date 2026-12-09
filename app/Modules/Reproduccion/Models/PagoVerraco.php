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

    protected static function booted(): void
    {
        static::saved(function (self $pago) {
            if ($pago->animal_id) {
                $pago->marcarLechonTransferido((int) $pago->animal_id);
            }
        });

        static::updating(function (self $pago) {
            $anterior = (int) $pago->getOriginal('animal_id');

            if ($anterior && $anterior !== (int) $pago->animal_id) {
                $pago->liberarLechon($anterior);
            }
        });

        static::deleted(function (self $pago) {
            if ($pago->animal_id) {
                $pago->liberarLechon((int) $pago->animal_id);
            }
        });
    }

    public function marcarLechonTransferido(int $animalId): void
    {
        $animal = Animal::find($animalId);

        if ($animal && ! in_array($animal->estado, ['vendido', 'muerto', 'descartado'], true)) {
            $animal->update(['estado' => 'transferido']);
        }
    }

    public function liberarLechon(int $animalId): void
    {
        $animal = Animal::find($animalId);

        if ($animal && $animal->estado === 'transferido') {
            $animal->update(['estado' => 'activo']);
        }
    }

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
        if ($this->animal_id) {
            return null;
        }

        return [
            'fecha' => $this->fecha?->toDateString(),
            'tipo' => 'egreso',
            'categoria' => 'Pago de verraco',
            'concepto' => 'Pago de verraco en efectivo',
            'monto' => (float) $this->valor,
            'moneda' => $this->moneda ?: 'CUP',
            'notas' => $this->notas,
        ];
    }
}
