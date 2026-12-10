<?php

namespace App\Modules\Animales\Models;

use App\Modules\Catalogos\Models\Corral;
use App\Modules\Catalogos\Models\Raza;
use App\Modules\Crianza\Models\Alimentacion;
use App\Modules\Crianza\Models\Tratamiento;
use App\Modules\Economia\Support\RegistraMovimientoFinanciero;
use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Reproduccion\Models\Celo;
use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Reproduccion\Models\Parto;
use App\Modules\Reproduccion\Models\Servicio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Animal extends Model
{
    use RegistraMovimientoFinanciero;

    protected $table = 'animales';

    protected $fillable = [
        'identificador', 'nombre', 'sexo', 'raza_id', 'corral_id', 'categoria',
        'fecha_nacimiento', 'peso_nacimiento', 'origen', 'madre_id', 'padre_id',
        'estado', 'fecha_ingreso', 'notas', 'costo_adquisicion', 'fecha_adquisicion',
        'valor_residual', 'vida_util_meses', 'fecha_destete', 'fecha_primera_monta',
        'camada_id',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_ingreso' => 'date',
        'fecha_adquisicion' => 'date',
        'fecha_destete' => 'date',
        'fecha_primera_monta' => 'date',
        'peso_nacimiento' => 'decimal:2',
        'costo_adquisicion' => 'decimal:2',
        'valor_residual' => 'decimal:2',
        'vida_util_meses' => 'integer',
    ];

    protected $appends = [
        'raza_nombre', 'corral_nombre', 'madre_identificador', 'padre_identificador',
        'sexo_label', 'categoria_label', 'estado_label', 'peso_actual', 'ultimo_pesaje_fecha',
    ];

    public function raza(): BelongsTo
    {
        return $this->belongsTo(Raza::class);
    }

    public function corral(): BelongsTo
    {
        return $this->belongsTo(Corral::class);
    }

    public function madre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'madre_id');
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'padre_id');
    }

    public function camada(): BelongsTo
    {
        return $this->belongsTo(Camada::class);
    }

    public function pesajes(): HasMany
    {
        return $this->hasMany(Pesaje::class);
    }

    public function ultimoPesaje(): HasOne
    {
        return $this->hasOne(Pesaje::class)->latestOfMany('fecha');
    }

    public function celos(): HasMany
    {
        return $this->hasMany(Celo::class, 'cerda_id');
    }

    public function servicios(): HasMany
    {
        return $this->hasMany(Servicio::class, 'cerda_id');
    }

    public function gestaciones(): HasMany
    {
        return $this->hasMany(Gestacion::class, 'cerda_id');
    }

    public function partos(): HasMany
    {
        return $this->hasMany(Parto::class, 'cerda_id');
    }

    public function camadas(): HasMany
    {
        return $this->hasMany(Camada::class, 'cerda_id');
    }

    public function alimentaciones(): HasMany
    {
        return $this->hasMany(Alimentacion::class);
    }

    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class);
    }

    public function getRazaNombreAttribute(): ?string
    {
        return $this->raza?->nombre;
    }

    public function getCorralNombreAttribute(): ?string
    {
        return $this->corral?->nombre;
    }

    public function getMadreIdentificadorAttribute(): ?string
    {
        return $this->madre?->identificador;
    }

    public function getPadreIdentificadorAttribute(): ?string
    {
        return $this->padre?->identificador;
    }

    public function getSexoLabelAttribute(): string
    {
        return $this->sexo === 'macho' ? 'Macho' : 'Hembra';
    }

    public function getCategoriaLabelAttribute(): string
    {
        return [
            'lechon' => 'Lechón',
            'destete' => 'Destete',
            'engorde' => 'Engorde',
            'reproductor' => 'Reproductor',
            'reproductora' => 'Reproductora',
            'semental' => 'Semental',
        ][$this->categoria] ?? ucfirst($this->categoria);
    }

    public function getEstadoLabelAttribute(): string
    {
        return [
            'activo' => 'Activo',
            'vendido' => 'Vendido',
            'muerto' => 'Muerto',
            'descartado' => 'Descartado',
            'transferido' => 'Transferido a verraco',
        ][$this->estado] ?? ucfirst($this->estado);
    }

    public function getPesoActualAttribute(): ?string
    {
        return $this->ultimoPesaje?->peso ?? $this->peso_nacimiento;
    }

    public function getUltimoPesajeFechaAttribute(): ?string
    {
        return $this->ultimoPesaje?->fecha?->format('Y-m-d');
    }

    protected function movimientoFinancieroDatos(): ?array
    {
        if ($this->origen !== 'comprado' || (float) ($this->costo_adquisicion ?? 0) <= 0) {
            return null;
        }

        $fecha = $this->fecha_adquisicion?->toDateString()
            ?? $this->fecha_ingreso?->toDateString();

        if (! $fecha) {
            return null;
        }

        return [
            'fecha' => $fecha,
            'tipo' => 'egreso',
            'categoria' => 'Compra de animal',
            'concepto' => mb_substr('Compra de animal · '.$this->identificador, 0, 250),
            'monto' => (float) $this->costo_adquisicion,
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'notas' => $this->notas,
        ];
    }
}
