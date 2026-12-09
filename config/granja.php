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
    | Parámetros de costeo
    |--------------------------------------------------------------------------
    */
    'depreciacion' => [
        'vida_util_meses' => env('GRANJA_VIDA_UTIL_REPRODUCTORA', 36),
    ],
];
