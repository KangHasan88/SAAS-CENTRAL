<?php

if (! function_exists('money_idr')) {
    function money_idr(int|float|null $amountCents): string
    {
        $amount = ((int) ($amountCents ?? 0)) / 100;

        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
