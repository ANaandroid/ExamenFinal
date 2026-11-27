<?php

namespace App\Http\Requests;

use App\Data\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtro de fechas de los reportes. Por defecto: los últimos 12 meses.
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Gate "viewReports" en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['from' => 'desde', 'to' => 'hasta'];
    }

    public function range(): DateRange
    {
        $months = (int) config('vetcare.reports.default_months');

        return new DateRange(
            $this->filled('from') ? CarbonImmutable::parse($this->validated('from')) : today()->subMonths($months - 1)->startOfMonth(),
            $this->filled('to') ? CarbonImmutable::parse($this->validated('to')) : today(),
        );
    }
}
