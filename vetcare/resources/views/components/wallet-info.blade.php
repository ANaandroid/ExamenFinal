{{-- Datos de Yape / Plin para pagar (config/vetcare.php → billing.wallet). --}}
@php($wallet = config('vetcare.billing.wallet'))

@if (filled($wallet['number']))
    <div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-xl bg-gradient-to-r from-violet-600 to-fuchsia-500 p-4 text-white shadow-sm']) }}>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-white/20 text-lg font-bold">S/</span>
        <div class="text-sm leading-tight">
            <p class="text-white/80">Paga con Yape o Plin</p>
            <p class="text-xl font-bold tracking-wide">{{ trim(chunk_split(preg_replace('/\D/', '', $wallet['number']), 3, ' ')) }}</p>
            @if (filled($wallet['holder']))
                <p class="text-white/90">a nombre de {{ $wallet['holder'] }}</p>
            @endif
        </div>
    </div>
@endif
