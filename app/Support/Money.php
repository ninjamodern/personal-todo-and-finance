<?php

namespace App\Support;

class Money
{
    /**
     * Parse Indonesian or standard decimal money string into float rounded to 2 decimals.
     * Examples:
     *  - "85661585,51"    -> 85661585.51
     *  - "85.661.585,51"  -> 85661585.51
     *  - "85661585.51"    -> 85661585.51
     *  - "85,661,585.51"  -> 85661585.51
     *  - "200.000"        -> 200000.0
     */
    public static function parse(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $str = trim((string) $value);
        if ($str === '') {
            return 0.0;
        }

        // Remove currency symbols and spaces
        $str = preg_replace('/[^0-9,.\-]/', '', $str) ?? '';
        if ($str === '' || $str === '-') {
            return 0.0;
        }

        $hasComma = str_contains($str, ',');
        $hasDot = str_contains($str, '.');

        if ($hasComma && $hasDot) {
            $lastComma = strrpos($str, ',');
            $lastDot = strrpos($str, '.');

            if ($lastComma > $lastDot) {
                // Indonesian format: 85.661.585,51
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                // US format: 85,661,585.51
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            // Only comma(s)
            if (substr_count($str, ',') === 1) {
                $parts = explode(',', $str);
                // If 1-2 digits after comma -> decimal separator (85661585,51)
                if (strlen($parts[1]) <= 2) {
                    $str = $parts[0].'.'.$parts[1];
                } else {
                    $str = str_replace(',', '', $str);
                }
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasDot) {
            // Only dot(s): 200.000 -> thousands, 85661585.51 -> decimal
            if (substr_count($str, '.') === 1) {
                $parts = explode('.', $str);
                if (strlen($parts[1]) === 3 && strlen($parts[0]) >= 1) {
                    $str = $parts[0].$parts[1];
                }
            } else {
                $str = str_replace('.', '', $str);
            }
        }

        return round((float) $str, 2);
    }

    /**
     * Format money in Indonesian style: show ",xx" only when there are cents.
     */
    public static function format(float|int|string $amount, bool $withPrefix = true): string
    {
        $val = round((float) $amount, 2);
        $hasDecimals = abs($val - round($val)) >= 0.005;
        $formatted = number_format($val, $hasDecimals ? 2 : 0, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }

    /**
     * Format for input value (Indonesian decimal comma when cents exist, no thousand dots).
     */
    public static function formatInput(float|int|string $amount): string
    {
        $val = round((float) $amount, 2);
        $hasDecimals = abs($val - round($val)) >= 0.005;

        return $hasDecimals
            ? number_format($val, 2, ',', '')
            : (string) (int) round($val);
    }
}
