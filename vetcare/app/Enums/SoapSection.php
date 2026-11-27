<?php

namespace App\Enums;

/**
 * Secciones de la consulta en formato SOAP y los campos de texto de cada una.
 * Los signos vitales (Objetivo) y la receta (Plan) se muestran aparte.
 */
enum SoapSection: string
{
    case Subjective = 'S';
    case Objective = 'O';
    case Assessment = 'A';
    case Plan = 'P';

    public function label(): string
    {
        return match ($this) {
            self::Subjective => 'Subjetivo',
            self::Objective => 'Objetivo',
            self::Assessment => 'Evaluación',
            self::Plan => 'Plan',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Subjective => 'Motivo, síntomas y lo que cuenta el dueño',
            self::Objective => 'Signos vitales y examen físico',
            self::Assessment => 'Diagnóstico',
            self::Plan => 'Tratamiento, receta y próxima visita',
        };
    }

    /** @return array<string, string> campo => etiqueta */
    public function textFields(): array
    {
        return match ($this) {
            self::Subjective => ['symptoms' => 'Síntomas', 'anamnesis' => 'Anamnesis (lo que cuenta el dueño)'],
            self::Objective => ['physical_exam' => 'Examen físico'],
            self::Assessment => ['diagnosis' => 'Diagnóstico'],
            self::Plan => ['treatment' => 'Tratamiento', 'observations' => 'Observaciones'],
        };
    }
}
