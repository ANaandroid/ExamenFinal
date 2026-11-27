<?php

namespace App\Services;

use App\Enums\VaccinationType;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\Billing\ChargeService;
use App\Services\Inventory\StockService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Carnet de vacunación: registrar dosis, calcular la próxima y dar por
 * cumplida la dosis anterior de la misma vacuna.
 */
class VaccinationService
{
    /** Unidades del producto que se descuentan por cada dosis aplicada. */
    private const UNITS_PER_DOSE = 1;

    public function __construct(
        private readonly StockService $stock,
        private readonly ChargeService $charges,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  datos validados (next_dose_at null = calcular)
     */
    public function record(
        Pet $pet,
        array $attributes,
        User $appliedBy,
        bool $finalDose = false,
        ?Product $product = null,
        ?ProductBatch $batch = null,
    ): Vaccination {
        return DB::transaction(function () use ($pet, $attributes, $appliedBy, $finalDose, $product, $batch) {
            $vaccination = $pet->vaccinations()->create([
                ...$this->withNextDose($attributes, $finalDose),
                'veterinarian_id' => $appliedBy->veterinarian?->id,
                'product_id' => $product?->id,
                'product_batch_id' => $batch?->id,
            ]);

            // La dosis aplicada sale del inventario (una sola vez por vacunación).
            if ($product !== null) {
                $this->stock->consume($vaccination, $product, self::UNITS_PER_DOSE, "Aplicada a {$pet->name}", $appliedBy, $batch);
                $this->charges->chargeVaccination($vaccination, $appliedBy); // se cobra sin volver a descontar
            }

            $this->refreshSupersededDoses($vaccination);

            return $vaccination;
        });
    }

    /** @param  array<string, mixed>  $attributes */
    public function update(Vaccination $vaccination, array $attributes, bool $finalDose = false): Vaccination
    {
        return DB::transaction(function () use ($vaccination, $attributes, $finalDose) {
            $previous = $vaccination->only(['pet_id', 'type', 'name']);

            $vaccination->fill($this->withNextDose($attributes, $finalDose));

            // Si cambió la fecha de la próxima dosis, el aviso se vuelve a enviar.
            if ($vaccination->isDirty('next_dose_at')) {
                $vaccination->reminder_sent_at = null;
            }

            $vaccination->save();

            $this->refreshSupersededDoses($vaccination);
            $this->refreshSupersededDoses(new Vaccination($previous)); // por si cambió el nombre

            return $vaccination;
        });
    }

    /** @throws ValidationException si la dosis ya fue cobrada en un comprobante vigente */
    public function delete(Vaccination $vaccination, ?User $deletedBy = null): void
    {
        DB::transaction(function () use ($vaccination, $deletedBy) {
            // Una dosis cobrada no se borra: el producto ya se consumió y el cliente ya pagó.
            // Hay que anular primero el comprobante.
            if ($this->charges->isBilled($vaccination)) {
                throw ValidationException::withMessages([
                    'vaccination' => 'Esta dosis ya fue cobrada en un comprobante. Anula el comprobante antes de eliminarla.',
                ]);
            }

            $vaccination->delete();

            // Si había descontado stock, la dosis vuelve al inventario; su cargo, si no se cobró, se quita.
            $this->charges->removeForVaccination($vaccination);
            $this->stock->restore($vaccination, 'Vacunación eliminada del carnet', $deletedBy);

            // Si era la última dosis, la anterior vuelve a contar para los recordatorios.
            $this->refreshSupersededDoses($vaccination);
        });
    }

    /**
     * Fecha de la próxima dosis según el intervalo configurado para el tipo
     * (config/vetcare.php → next_dose_months).
     */
    public function nextDoseFor(VaccinationType $type, CarbonInterface $appliedAt): CarbonImmutable
    {
        return CarbonImmutable::parse($appliedAt)->addMonthsNoOverflow($type->defaultIntervalMonths());
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function withNextDose(array $attributes, bool $finalDose): array
    {
        if ($finalDose) {
            return [...$attributes, 'next_dose_at' => null];
        }

        $attributes['next_dose_at'] ??= $this->nextDoseFor(
            VaccinationType::from($attributes['type']),
            CarbonImmutable::parse($attributes['applied_at']),
        );

        return $attributes;
    }

    /**
     * Solo la dosis más reciente de cada vacuna cuenta para los recordatorios;
     * las anteriores quedan marcadas como reemplazadas.
     */
    private function refreshSupersededDoses(Vaccination $reference): void
    {
        $doses = Vaccination::query()
            ->where('pet_id', $reference->pet_id)
            ->where('type', $reference->type)
            ->where('name', $reference->name)
            ->latest('applied_at')
            ->latest('id')
            ->get();

        $latest = $doses->first();

        foreach ($doses as $dose) {
            $supersededAt = $dose->is($latest) ? null : ($dose->superseded_at ?? now());

            if ($dose->superseded_at?->toDateTimeString() !== $supersededAt?->toDateTimeString()) {
                $dose->update(['superseded_at' => $supersededAt]);
            }
        }
    }
}
