<?php

return [

    /*
    | Administrador inicial que crea database/seeders/AdminUserSeeder.
    | Se lee desde .env (vía config para que funcione con config:cache).
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Límites de subida de fotos y videos (en MB). La pantalla
    | Administración > Configuración > Servidor avisa si PHP no los permite.
    */
    'media' => [
        'max_image_mb' => (int) env('MEDIA_MAX_IMAGE_MB', 10),
        'max_video_mb' => (int) env('MEDIA_MAX_VIDEO_MB', 100),
        // Minutos de validez de las URLs firmadas de archivos privados.
        'url_ttl_minutes' => (int) env('MEDIA_URL_TTL_MINUTES', 30),
        // Formatos admitidos (se valida el contenido real del archivo).
        'image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'video_mimes' => ['video/mp4', 'video/quicktime', 'video/webm'],
        'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov', 'webm'],
        'max_files_per_upload' => 10,
        // Miniaturas WebP (GD): lado mayor en px y límite de megapíxeles a procesar.
        'thumbnail_size' => 480,
        'thumbnail_max_megapixels' => 40,
    ],

    // Documento firmado del consentimiento: PDF, JPG o PNG.
    'consent_document_max_mb' => 10,

    /*
    | Valores iniciales de Administración > Configuración > Datos de la clínica.
    | Lo que se guarde desde la web (tabla clinic_settings) tiene prioridad.
    */
    'clinic_defaults' => [
        'clinic_name' => 'FisioVida Terapia',
        'ruc' => null,
        'address' => null,
        'phone' => null,
        'email' => null,
        'receipt_footer' => null,
        'anpd_registration' => null, // N.° de inscripción del banco de datos ante la ANPD
        'default_appointment_minutes' => 60,
        'active_patient_days' => 60,
    ],

    /*
    | Feriados nacionales de fecha fija del Perú (mes-día). Jueves y Viernes
    | Santo se calculan cada año a partir de la Pascua. La lista es un punto de
    | partida: los feriados cargados se pueden editar o borrar desde la web.
    */
    'national_holidays' => [
        '01-01' => 'Año Nuevo',
        '05-01' => 'Día del Trabajo',
        '06-07' => 'Batalla de Arica y Día de la Bandera',
        '06-29' => 'San Pedro y San Pablo',
        '07-23' => 'Día de la Fuerza Aérea del Perú',
        '07-28' => 'Fiestas Patrias',
        '07-29' => 'Fiestas Patrias',
        '08-06' => 'Batalla de Junín',
        '08-30' => 'Santa Rosa de Lima',
        '10-08' => 'Combate de Angamos',
        '11-01' => 'Día de Todos los Santos',
        '12-08' => 'Inmaculada Concepción',
        '12-09' => 'Batalla de Ayacucho',
        '12-25' => 'Navidad',
    ],

];
