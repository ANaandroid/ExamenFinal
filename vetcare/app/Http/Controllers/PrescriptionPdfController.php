<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descarga de la receta en PDF.
 */
class PrescriptionPdfController extends Controller
{
    public function __invoke(Prescription $prescription): Response
    {
        $prescription->load(['items', 'medicalRecord.pet.client', 'medicalRecord.veterinarian.user']);

        Gate::authorize('view', $prescription);

        $record = $prescription->medicalRecord;
        $fileName = 'receta-'.Str::slug($record->pet->name).'-'.$record->visit_date->format('Y-m-d').'.pdf';

        return Pdf::loadView('prescriptions.pdf', [
            'prescription' => $prescription,
            'record' => $record,
            'clinic' => config('vetcare.clinic'),
        ])->download($fileName);
    }
}
