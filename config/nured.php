<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Código geográfico NURED
    |--------------------------------------------------------------------------
    |
    | Prefijo de cinco dígitos del NURED. Hoy se usa 30101, pero se deja
    | parametrizado para una futura regionalización o instalación.
    |
    */

    'codigo_geografico' => env('NURED_CODIGO_GEOGRAFICO', '30101'),

    /*
    |--------------------------------------------------------------------------
    | Longitudes mínimas de correlativos
    |--------------------------------------------------------------------------
    |
    | No son longitudes fijas: al superar el máximo de dígitos, el código
    | crece automáticamente sin reiniciar ni reutilizar correlativos.
    |
    */

    'longitud_minima_correlativo' => 4,

    'longitud_minima_hijo' => 2,

];
