<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Horario semanal de un veterinario: varios bloques por día, sin cruzarse.
 */
class ScheduleRequest extends FormRequest
{
    public const MAX_BLOCKS = 28;

    public function authorize(): bool
    {
        return true; // UserPolicy::manageSchedule en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'blocks' => ['array', 'max:'.self::MAX_BLOCKS],
            'blocks.*.day_of_week' => ['required', 'integer', Rule::in(array_keys(Schedule::DAYS))],
            'blocks.*.start_time' => ['required', 'date_format:H:i'],
            'blocks.*.end_time' => ['required', 'date_format:H:i', 'after:blocks.*.start_time'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach (collect($this->blocks())->groupBy('day_of_week') as $day => $blocks) {
                    $sorted = $blocks->sortBy('start_time')->values();

                    foreach ($sorted->skip(1) as $i => $block) {
                        if ($block['start_time'] < $sorted[$i - 1]['end_time']) {
                            $validator->errors()->add('blocks', 'Los bloques del '.Schedule::DAYS[$day].' se cruzan.');
                            break;
                        }
                    }
                }
            },
        ];
    }

    /** @return list<array{day_of_week: int, start_time: string, end_time: string}> */
    public function blocks(): array
    {
        return array_map(fn (array $block) => [
            'day_of_week' => (int) $block['day_of_week'],
            'start_time' => $block['start_time'],
            'end_time' => $block['end_time'],
        ], array_values($this->validated('blocks', [])));
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'blocks.*.day_of_week' => 'día',
            'blocks.*.start_time' => 'hora de inicio',
            'blocks.*.end_time' => 'hora de fin',
        ];
    }
}
