<?php

/*
| Catálogo clínico (Módulo 3). Las claves (hombro, flexion…) se guardan en la
| base de datos: no cambiarlas una vez en uso; sí se pueden agregar nuevas o
| corregir etiquetas y rangos.
|
| ROM: rango normal de referencia en grados (AAOS). "sided" indica si el
| movimiento se mide por lado (izquierdo/derecho) o no aplica (p. ej. flexión
| de columna).
*/

$limb = fn (string $label, int $max, int $min = 0) => ['label' => $label, 'normal' => [$min, $max], 'sided' => true];
$axial = fn (string $label, int $max, bool $sided = false) => ['label' => $label, 'normal' => [0, $max], 'sided' => $sided];

return [

    'rom' => [
        'hombro' => ['label' => 'Hombro', 'movements' => [
            'flexion' => $limb('Flexión', 180),
            'extension' => $limb('Extensión', 60),
            'abduccion' => $limb('Abducción', 180),
            'aduccion' => $limb('Aducción', 45),
            'rotacion_interna' => $limb('Rotación interna', 70),
            'rotacion_externa' => $limb('Rotación externa', 90),
        ]],
        'codo' => ['label' => 'Codo', 'movements' => [
            'flexion' => $limb('Flexión', 150),
            'extension' => $limb('Extensión', 0),
        ]],
        'antebrazo' => ['label' => 'Antebrazo', 'movements' => [
            'pronacion' => $limb('Pronación', 80),
            'supinacion' => $limb('Supinación', 80),
        ]],
        'muneca' => ['label' => 'Muñeca', 'movements' => [
            'flexion' => $limb('Flexión', 80),
            'extension' => $limb('Extensión', 70),
            'desviacion_radial' => $limb('Desviación radial', 20),
            'desviacion_cubital' => $limb('Desviación cubital', 30),
        ]],
        'cadera' => ['label' => 'Cadera', 'movements' => [
            'flexion' => $limb('Flexión', 120),
            'extension' => $limb('Extensión', 30),
            'abduccion' => $limb('Abducción', 45),
            'aduccion' => $limb('Aducción', 30),
            'rotacion_interna' => $limb('Rotación interna', 45),
            'rotacion_externa' => $limb('Rotación externa', 45),
        ]],
        'rodilla' => ['label' => 'Rodilla', 'movements' => [
            'flexion' => $limb('Flexión', 135),
            'extension' => $limb('Extensión', 0),
        ]],
        'tobillo' => ['label' => 'Tobillo', 'movements' => [
            'dorsiflexion' => $limb('Dorsiflexión', 20),
            'plantiflexion' => $limb('Plantiflexión', 50),
            'inversion' => $limb('Inversión', 35),
            'eversion' => $limb('Eversión', 15),
        ]],
        'columna_cervical' => ['label' => 'Columna cervical', 'movements' => [
            'flexion' => $axial('Flexión', 45),
            'extension' => $axial('Extensión', 45),
            'inclinacion_lateral' => $axial('Inclinación lateral', 45, sided: true),
            'rotacion' => $axial('Rotación', 80, sided: true),
        ]],
        'columna_lumbar' => ['label' => 'Columna dorsolumbar', 'movements' => [
            'flexion' => $axial('Flexión', 80),
            'extension' => $axial('Extensión', 25),
            'inclinacion_lateral' => $axial('Inclinación lateral', 35, sided: true),
            'rotacion' => $axial('Rotación', 45, sided: true),
        ]],
    ],

    /*
    | Grupos musculares para la fuerza (escala de Daniels, enteros 0–5).
    | Lista cerrada: para agregar uno, añadirlo aquí.
    */
    'muscle_groups' => [
        'flexores_cuello' => ['label' => 'Flexores de cuello', 'sided' => false],
        'extensores_cuello' => ['label' => 'Extensores de cuello', 'sided' => false],
        'flexores_tronco' => ['label' => 'Flexores de tronco (abdominales)', 'sided' => false],
        'extensores_tronco' => ['label' => 'Extensores de tronco', 'sided' => false],
        'flexores_hombro' => ['label' => 'Flexores de hombro', 'sided' => true],
        'extensores_hombro' => ['label' => 'Extensores de hombro', 'sided' => true],
        'abductores_hombro' => ['label' => 'Abductores de hombro', 'sided' => true],
        'rotadores_internos_hombro' => ['label' => 'Rotadores internos de hombro', 'sided' => true],
        'rotadores_externos_hombro' => ['label' => 'Rotadores externos de hombro', 'sided' => true],
        'flexores_codo' => ['label' => 'Flexores de codo', 'sided' => true],
        'extensores_codo' => ['label' => 'Extensores de codo', 'sided' => true],
        'pronadores' => ['label' => 'Pronadores de antebrazo', 'sided' => true],
        'supinadores' => ['label' => 'Supinadores de antebrazo', 'sided' => true],
        'flexores_muneca' => ['label' => 'Flexores de muñeca', 'sided' => true],
        'extensores_muneca' => ['label' => 'Extensores de muñeca', 'sided' => true],
        'prension' => ['label' => 'Prensión de la mano', 'sided' => true],
        'flexores_cadera' => ['label' => 'Flexores de cadera', 'sided' => true],
        'extensores_cadera' => ['label' => 'Extensores de cadera (glúteo mayor)', 'sided' => true],
        'abductores_cadera' => ['label' => 'Abductores de cadera (glúteo medio)', 'sided' => true],
        'aductores_cadera' => ['label' => 'Aductores de cadera', 'sided' => true],
        'rotadores_internos_cadera' => ['label' => 'Rotadores internos de cadera', 'sided' => true],
        'rotadores_externos_cadera' => ['label' => 'Rotadores externos de cadera', 'sided' => true],
        'cuadriceps' => ['label' => 'Cuádriceps (extensores de rodilla)', 'sided' => true],
        'isquiotibiales' => ['label' => 'Isquiotibiales (flexores de rodilla)', 'sided' => true],
        'dorsiflexores' => ['label' => 'Dorsiflexores de tobillo (tibial anterior)', 'sided' => true],
        'flexores_plantares' => ['label' => 'Flexores plantares (tríceps sural)', 'sided' => true],
        'inversores' => ['label' => 'Inversores de tobillo', 'sided' => true],
        'eversores' => ['label' => 'Eversores de tobillo (peroneos)', 'sided' => true],
    ],

    // Escala de Daniels (solo enteros).
    'strength_grades' => [
        0 => 'Sin contracción',
        1 => 'Contracción sin movimiento',
        2 => 'Movimiento sin gravedad',
        3 => 'Movimiento contra la gravedad',
        4 => 'Contra resistencia moderada',
        5 => 'Fuerza normal',
    ],
];
