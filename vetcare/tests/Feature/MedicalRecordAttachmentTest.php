<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class MedicalRecordAttachmentTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function pdf(string $name = 'analisis.pdf', int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    public function test_files_uploaded_with_the_consultation_go_to_the_private_disk(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        $this->actingAs($vet->user)->post(route('medical-records.store', $appointment), [
            'reason' => 'Cojera',
            'attachments' => [$this->pdf(), UploadedFile::fake()->create('rx.png', 200, 'image/png')],
        ])->assertRedirect();

        $record = MedicalRecord::sole();
        $this->assertSame(['analisis.pdf', 'rx.png'], $record->attachments->pluck('original_name')->all());

        foreach ($record->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
            Storage::disk('public')->assertMissing($attachment->path);
            $this->assertStringNotContainsString($attachment->original_name, $attachment->path); // nombre aleatorio
        }
    }

    public function test_invalid_type_or_size_is_rejected(): void
    {
        config(['vetcare.attachments.max_kb' => 500]);
        $vet = $this->veterinarian();
        $record = MedicalRecord::factory()->for($vet)->create();

        $this->actingAs($vet->user)
            ->post(route('attachments.store', $record), ['attachments' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]])
            ->assertSessionHasErrors('attachments.0');

        $this->actingAs($vet->user)
            ->post(route('attachments.store', $record), ['attachments' => [$this->pdf('grande.pdf', 900)]])
            ->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, MedicalRecordAttachment::count());
    }

    public function test_staff_and_owner_download_but_other_clients_cannot(): void
    {
        $owner = $this->clientUser();
        $vet = $this->veterinarian();
        $record = MedicalRecord::factory()->for($vet)->for($this->petOf($owner))->create();

        $this->actingAs($vet->user)->post(route('attachments.store', $record), ['attachments' => [$this->pdf()]]);
        $attachment = MedicalRecordAttachment::sole();

        foreach ([$owner, $this->userWithRole(UserRole::Receptionist)] as $user) {
            $this->actingAs($user)->get(route('attachments.show', $attachment))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        $this->actingAs($this->clientUser())->get(route('attachments.show', $attachment))->assertForbidden();
        $this->actingAs($owner)->post(route('attachments.store', $record), ['attachments' => [$this->pdf()]])->assertForbidden();
        $this->actingAs($owner)->delete(route('attachments.destroy', $attachment))->assertForbidden();
    }

    public function test_detail_page_lists_attachments_without_lazy_loading(): void
    {
        $vet = $this->veterinarian();
        $record = MedicalRecord::factory()->for($vet)->create();
        $this->actingAs($vet->user)->post(route('attachments.store', $record), ['attachments' => [$this->pdf('a.pdf'), $this->pdf('b.pdf')]]);

        // En modo estricto, una consulta N+1 lanzaría una excepción.
        $this->actingAs($vet->user)
            ->get(route('medical-records.show', $record))
            ->assertOk()
            ->assertSeeInOrder(['a.pdf', 'b.pdf'])
            ->assertSee('Eliminar');
    }

    public function test_deleting_the_attachment_deletes_the_file(): void
    {
        $vet = $this->veterinarian();
        $record = MedicalRecord::factory()->for($vet)->create();
        $this->actingAs($vet->user)->post(route('attachments.store', $record), ['attachments' => [$this->pdf()]]);
        $attachment = MedicalRecordAttachment::sole();

        $this->actingAs($vet->user)->delete(route('attachments.destroy', $attachment))->assertRedirect();

        $this->assertModelMissing($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_deleting_the_consultation_deletes_its_files_and_only_admin_can(): void
    {
        $vet = $this->veterinarian();
        $record = MedicalRecord::factory()->for($vet)->create();
        $this->actingAs($vet->user)->post(route('attachments.store', $record), ['attachments' => [$this->pdf('a.pdf'), $this->pdf('b.pdf')]]);
        $paths = MedicalRecordAttachment::pluck('path');

        $this->actingAs($vet->user)->delete(route('medical-records.destroy', $record))->assertForbidden();

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->delete(route('medical-records.destroy', $record))
            ->assertRedirect(route('pets.show', $record->pet_id));

        $this->assertModelMissing($record);
        $this->assertSame(0, MedicalRecordAttachment::count());
        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
    }
}
