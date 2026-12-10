<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Información de la explotación
    |--------------------------------------------------------------------------
    */
    'nombre' => env('GRANJA_NOMBRE', 'Granja Porcina'),

    /*
    |--------------------------------------------------------------------------
    | Moneda principal
    |--------------------------------------------------------------------------
    | Toda la aplicación trabaja por defecto con pesos cubanos (CUP).
    */
    'moneda' => [
        'codigo' => env('GRANJA_MONEDA', 'CUP'),
        'simbolo' => env('GRANJA_SIMBOLO', '$'),
        'decimales' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Parámetros zootécnicos de referencia
    |--------------------------------------------------------------------------
    */
    'reproduccion' => [
        'dias_gestacion' => 114,
        'dias_lactancia' => 28,
        'dias_destete' => 28,
    ],

    /*
    |--------------------------------------------------------------------------
    | Parámetros de comercialización
    |--------------------------------------------------------------------------
    | Los animales se consideran próximos al peso de venta cuando su último
    | pesaje se encuentra dentro del margen configurado alrededor del objetivo.
    */
    'comercializacion' => [
        'peso_objetivo_kg' => env('GRANJA_PESO_OBJETIVO', 45),
        'margen_proximo_kg' => env('GRANJA_MARGEN_PESO', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Parámetros de costeo
    |--------------------------------------------------------------------------
    */
    'depreciacion' => [
        'vida_util_meses' => env('GRANJA_VIDA_UTIL_REPRODUCTORA', 36),
    ],
];
