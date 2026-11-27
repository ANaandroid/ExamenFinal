<?php

namespace App\Services\Messaging;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Prescription;
use App\Models\Vaccination;

/**
 * Enlaces https://wa.me/<número>?text=<mensaje> para enviar recordatorios
 * por WhatsApp sin API de pago: el personal abre el chat con el mensaje
 * ya escrito y lo envía desde su teléfono o WhatsApp Web.
 */
class WhatsAppLinkBuilder
{
    /** Límites de un número internacional (E.164: hasta 15 dígitos). */
    private const MIN_INTERNATIONAL_DIGITS = 8;

    private const MAX_INTERNATIONAL_DIGITS = 15;

    /** Largo de un número local sin código de país (Perú: 9 dígitos de celular). */
    private const LOCAL_MAX_DIGITS = 9;

    /**
     * Normaliza un teléfono al formato internacional sin "+" (ej. 51987654321).
     * Devuelve null si no parece un número válido.
     */
    public function normalize(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $hasPlus = str_starts_with(trim($phone), '+');
        $digits = preg_replace('/\D/', '', $phone);
        $countryCode = (string) config('vetcare.whatsapp.country_code');

        if (str_starts_with($digits, '00')) { // 0051…
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        if (! $hasPlus) {
            $digits = ltrim($digits, '0'); // prefijo de larga distancia nacional

            if (strlen($digits) <= self::LOCAL_MAX_DIGITS) {
                $digits = $countryCode.$digits;
            }
        }

        $length = strlen($digits);

        return $length >= self::MIN_INTERNATIONAL_DIGITS && $length <= self::MAX_INTERNATIONAL_DIGITS ? $digits : null;
    }

    public function appointmentReminder(Appointment $appointment): ?string
    {
        $client = $appointment->pet->client;

        return $this->link($client, sprintf(
            "Hola %s 👋, te recordamos la cita de %s en %s: %s con %s (%s).\nSi no puedes asistir, avísanos por este medio. ¡Gracias!",
            $client->first_name,
            $appointment->pet->name,
            config('vetcare.clinic.name'),
            $appointment->starts_at->translatedFormat('l d \d\e F \a \l\a\s H:i'),
            $appointment->veterinarian->name,
            $appointment->service->name,
        ));
    }

    public function vaccinationDue(Vaccination $vaccination): ?string
    {
        $client = $vaccination->pet->client;

        return $this->link($client, sprintf(
            'Hola %s 👋, a %s le toca su próxima dosis de %s el %s. ¿Te reservamos una cita en %s?',
            $client->first_name,
            $vaccination->pet->name,
            $vaccination->name,
            $vaccination->next_dose_at->format('d/m/Y'),
            config('vetcare.clinic.name'),
        ));
    }

    public function prescription(Prescription $prescription): ?string
    {
        $record = $prescription->medicalRecord;
        $client = $record->pet->client;

        $lines = $prescription->items
            ->map(fn ($item) => "• {$item->medication}: {$item->dose}, {$item->frequency}, durante {$item->duration}".($item->notes ? " ({$item->notes})" : ''))
            ->implode("\n");

        $text = "Hola {$client->first_name}, esta es la receta de {$record->pet->name} ({$record->visit_date->format('d/m/Y')}):\n{$lines}";

        if ($prescription->instructions) {
            $text .= "\nIndicaciones: {$prescription->instructions}";
        }

        return $this->link($client, $text."\n— {$record->veterinarian->name}, ".config('vetcare.clinic.name'));
    }

    private function link(Client $client, string $text): ?string
    {
        $number = $this->normalize($client->phone);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($text) : null;
    }
}
