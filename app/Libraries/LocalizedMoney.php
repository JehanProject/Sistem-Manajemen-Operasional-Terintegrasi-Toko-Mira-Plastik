<?php

namespace App\Libraries;

final class LocalizedMoney
{
    public static function normalize(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $value) === 1) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }

        if (preg_match('/^\d{1,12},\d{1,2}$/', $value) === 1) {
            return str_replace(',', '.', $value);
        }

        return null;
    }
}
