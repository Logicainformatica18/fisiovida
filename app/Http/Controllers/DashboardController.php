<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/** Panel principal. Los indicadores de la clínica se agregan en el módulo Dashboard. */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('dashboard');
    }
}
