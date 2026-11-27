<?php

namespace App\Data;

/**
 * Receta ya validada: indicaciones generales y lista de medicamentos.
 */
final readonly class PrescriptionData
{
    /**
     * @param  list<array{medication: string, dose: string, frequency: string, duration: string, notes: ?string}>  $items
     */
    public function __construct(
        public ?string $instructions,
        public array $items,
    ) {}

    public function isEmpty(): bool
    {
        return blank($this->instructions) && $this->items === [];
    }
}
