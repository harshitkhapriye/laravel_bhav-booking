<?php

if (! function_exists('inr')) {
    /**
     * Format a number as Indian Rupee with Indian grouping (e.g. ₹56,08,600 or − ₹12,005).
     * Shows paise only when non-zero (unless $forceDecimals is true).
     */
    function inr(float|int|string|null $amount, bool $forceDecimals = false): string
    {
        $num = round((float) ($amount ?? 0), 2);
        $isNegative = $num < 0;
        $abs = abs($num);

        $hasDecimals = $forceDecimals || (abs($abs - round($abs)) >= 0.005);
        $formatted = number_format($abs, $hasDecimals ? 2 : 0, '.', '');
        [$intPart, $decPart] = array_pad(explode('.', $formatted), 2, '');

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $intPart = $rest.','.$lastThree;
        }

        $number = $hasDecimals ? $intPart.'.'.$decPart : $intPart;

        return $isNegative ? '− ₹'.$number : '₹'.$number;
    }
}

if (! function_exists('wt')) {
    /**
     * Format a metal weight with 3 decimal places (e.g. 98.000, −3.129 when $signed = true).
     */
    function wt(float|int|string|null $weight, bool $signed = false): string
    {
        $num = round((float) ($weight ?? 0), 3);
        if (abs($num) < 0.0005) {
            $num = 0.0;
        }

        $abs = number_format(abs($num), 3, '.', '');

        if ($num < 0) {
            return '−'.$abs;
        }

        if ($signed && $num > 0) {
            return '+'.$abs;
        }

        return $abs;
    }
}
