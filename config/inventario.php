<?php

return [
    'dias_aviso' => (int) env('INVENTARIO_DIAS_AVISO', 15),
    'max_mantenimientos_dia' => (int) env('INVENTARIO_MAX_MANTENIMIENTOS_DIA', 2),
    'inactividad_minutos' => (int) env('INVENTARIO_INACTIVIDAD_MINUTOS', 30),
    'admin_email' => env('ADMIN_EMAIL', 'admin@isosgroupsac.com'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'etiquetas' => [
        'pequena' => ['ancho_mm' => 30, 'alto_mm' => 10],
        'grande' => ['ancho_mm' => 50, 'alto_mm' => 30],
        'margen_mm' => 10,
    ],
];
