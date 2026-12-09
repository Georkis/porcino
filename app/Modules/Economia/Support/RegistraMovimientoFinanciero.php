<?php

namespace App\Modules\Economia\Support;

use App\Modules\Economia\Models\MovimientoFinanciero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait RegistraMovimientoFinanciero
{
    public static function bootRegistraMovimientoFinanciero(): void
    {
        static::saved(function (Model $model) {
            $model->sincronizarMovimientoFinanciero();
        });

        static::deleted(function (Model $model) {
            $model->movimientoFinanciero()->delete();
        });
    }

    public function movimientoFinanciero(): MorphOne
    {
        return $this->morphOne(MovimientoFinanciero::class, 'origen');
    }

    public function sincronizarMovimientoFinanciero(): void
    {
        $datos = $this->movimientoFinancieroDatos();

        if ($datos === null || (float) ($datos['monto'] ?? 0) <= 0) {
            $this->movimientoFinanciero()->delete();

            return;
        }

        $movimiento = $this->movimientoFinanciero()->first();

        if ($movimiento) {
            $movimiento->update($datos);

            return;
        }

        $this->movimientoFinanciero()->create($datos);
    }

    abstract protected function movimientoFinancieroDatos(): ?array;
}
