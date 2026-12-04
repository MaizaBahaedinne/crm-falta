<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Conversion des valeurs texte d'un CSV (formats français et Excel).
 */
final class Values
{
    public static function text(?string $value): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
    }

    public static function email(?string $value): ?string
    {
        $value = self::text($value);

        return $value === null ? null : Str::lower(str_replace(' ', '', $value));
    }

    /** Clé de comparaison d'un numéro : chiffres seuls, sans indicatif +216. */
    public static function phoneKey(?string $value): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $value);

        if (str_starts_with($digits, '00216')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '216') && strlen($digits) === 11) {
            $digits = substr($digits, 3);
        }

        return $digits === '' ? null : $digits;
    }

    public static function taxKey(?string $value): ?string
    {
        $key = Str::upper((string) preg_replace('/[\s.\-\/]+/', '', (string) $value));

        return $key === '' ? null : $key;
    }

    /** Montant « 12 500,000 », « 12.500,5 », « 12,500.50 », « 3000 DT ». */
    public static function decimal(?string $value, string $label): ?string
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        $clean = (string) preg_replace('/[^\d,.\-]/u', '', $value);
        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
            // virgule décimale : les points sont des séparateurs de milliers
            $clean = str_replace(['.', ','], ['', '.'], $clean);
        } else {
            $clean = str_replace(',', '', $clean);
        }

        if (! is_numeric($clean)) {
            throw new RowError(["{$label} : « {$value} » n'est pas un montant valide."]);
        }

        return $clean;
    }

    public static function integer(?string $value, string $label): ?int
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        $clean = (string) preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $value);

        if (! preg_match('/^\d+$/', $clean)) {
            throw new RowError(["{$label} : « {$value} » n'est pas un nombre entier."]);
        }

        return (int) $clean;
    }

    /** Date au format JJ/MM/AAAA, JJ-MM-AAAA, JJ.MM.AAAA ou AAAA-MM-JJ. */
    public static function date(?string $value, string $label): ?string
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        $date = substr($value, 0, 10);
        $formats = ['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'Y/m/d', 'd/m/y'];

        foreach ($formats as $format) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$format, $date);
            } catch (Throwable) {
                continue;
            }

            if ($parsed !== null && $parsed->format($format) === $date) {
                return $parsed->toDateString();
            }
        }

        throw new RowError(["{$label} : « {$value} » n'est pas une date valide (JJ/MM/AAAA)."]);
    }

    /**
     * Valeur parmi une liste fermée, à partir de libellés équivalents.
     *
     * @param  array<string, list<string>>  $choices  valeur => libellés acceptés
     */
    public static function choice(?string $value, array $choices, string $label): ?string
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        $needle = ImportField::normalizeHeader($value);

        foreach ($choices as $choice => $aliases) {
            foreach ([$choice, ...$aliases] as $alias) {
                if (ImportField::normalizeHeader($alias) === $needle) {
                    return $choice;
                }
            }
        }

        $accepted = implode(', ', array_map(fn (array $a, string $k) => $a[0] ?? $k, $choices, array_keys($choices)));

        throw new RowError(["{$label} : « {$value} » n'est pas reconnu (valeurs acceptées : {$accepted})."]);
    }

    public static function url(?string $value): ?string
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        return preg_match('#^https?://#i', $value) ? $value : 'https://'.$value;
    }
}
