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

];
