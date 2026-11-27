<?php

if (! function_exists('money')) {
    /** Formatea un monto con el símbolo de moneda configurado. */
    function money(float|int|string|null $amount): string
    {
        return config('vetcare.currency').' '.number_format((float) $amount, 2);
    }
}
