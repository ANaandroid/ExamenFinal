<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\View\View;

/**
 * Página pública de la clínica.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'services' => Service::query()->active()->orderBy('price')->get(),
        ]);
    }
}
