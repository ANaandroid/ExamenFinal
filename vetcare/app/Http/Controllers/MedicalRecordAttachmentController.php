<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicalRecordAttachmentRequest;
use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use App\Services\MedicalRecordAttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicalRecordAttachmentController extends Controller
{
    public function __construct(private readonly MedicalRecordAttachmentService $attachments) {}

    public function store(MedicalRecordAttachmentRequest $request, MedicalRecord $medicalRecord): RedirectResponse
    {
        Gate::authorize('update', $medicalRecord);

        $stored = $this->attachments->store($medicalRecord, $request->file('attachments'), $request->user());

        return back()->with('success', count($stored) === 1 ? 'Archivo adjuntado.' : count($stored).' archivos adjuntados.');
    }

    /** Descarga protegida: el archivo nunca está en una carpeta pública. */
    public function show(MedicalRecordAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        return Storage::disk(MedicalRecordAttachment::disk())->response(
            $attachment->path,
            $attachment->original_name,
            ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function destroy(MedicalRecordAttachment $attachment): RedirectResponse
    {
        Gate::authorize('delete', $attachment);

        $this->attachments->delete($attachment);

        return back()->with('success', 'Archivo eliminado.');
    }
}
