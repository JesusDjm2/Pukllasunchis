<?php

return [
    /*
    | Partes del módulo fuera del núcleo (Cruces y exportaciones, Visor territorial, Conciliación histórica y
    | Red de Egresados). Se ocultan de pestañas y paneles hasta replantearlas; su código se conserva.
    | Para mostrarlas: SEGUIMIENTO_MODULOS_EXTRA=true en .env.
    */
    'modulos_extra' => (bool) env('SEGUIMIENTO_MODULOS_EXTRA', false),
];
