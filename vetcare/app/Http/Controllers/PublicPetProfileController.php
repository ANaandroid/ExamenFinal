<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use Illuminate\View\View;

/**
 * Página pública del código QR de la mascota (para quien la encuentre si se
 * pierde). Solo muestra datos de contacto mínimos: nada clínico ni la dirección.
 */
class PublicPetProfileController extends Controller
{
    public function __invoke(Pet $pet): View
    {
        abort_if($pet->deceased, 404);

        $pet->load('client:id,first_name,phone');

        return view('public.pet', compact('pet'));
    }
}
