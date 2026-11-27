<?php

namespace App\Services;

use App\Models\Pet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Alta y actualización de la ficha de una mascota, incluida su foto.
 */
class PetProfileService
{
    private const PHOTO_DIRECTORY = 'pets';

    private const PHOTO_DISK = 'public';

    /** @param  array<string, mixed>  $attributes */
    public function create(array $attributes, ?UploadedFile $photo = null): Pet
    {
        return Pet::create([
            ...$attributes,
            'photo_path' => $this->storePhoto($photo),
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    public function update(Pet $pet, array $attributes, ?UploadedFile $photo = null): Pet
    {
        $oldPhoto = $pet->photo_path;

        if ($photo !== null) {
            $attributes['photo_path'] = $this->storePhoto($photo);
        }

        $pet->update($attributes);

        // La foto anterior se borra solo cuando la nueva ya quedó guardada.
        if ($photo !== null && $oldPhoto !== null) {
            Storage::disk(self::PHOTO_DISK)->delete($oldPhoto);
        }

        return $pet;
    }

    private function storePhoto(?UploadedFile $photo): ?string
    {
        return $photo?->store(self::PHOTO_DIRECTORY, self::PHOTO_DISK) ?: null;
    }
}
