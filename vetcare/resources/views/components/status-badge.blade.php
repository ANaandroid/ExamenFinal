@props(['appointment'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$appointment->status_color]) }}>
    {{ $appointment->status_label }}
</span>
