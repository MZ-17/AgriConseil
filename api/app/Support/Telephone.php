<?php

namespace App\Support;

/** Numéros camerounais : on stocke toujours le format international +2376XXXXXXXX. */
final class Telephone
{
    public const REGEX = '/^\+2376[0-9]{8}$/';

    /** « 690 12 34 56 », « 00237690123456 », « 237690123456 » → « +237690123456 ». */
    public static function normaliser(?string $numero): ?string
    {
        if ($numero === null) {
            return null;
        }
        $n = preg_replace('/[\s.\-()]/', '', trim($numero));
        if (str_starts_with($n, '00237')) {
            $n = '+'.substr($n, 2);
        } elseif (str_starts_with($n, '237') && strlen($n) === 12) {
            $n = '+'.$n;
        } elseif (preg_match('/^6[0-9]{8}$/', $n)) {
            $n = '+237'.$n;
        }

        return $n;
    }

    public static function estValide(?string $numero): bool
    {
        return $numero !== null && preg_match(self::REGEX, $numero) === 1;
    }

    /** +237690123456 → +237 69• ••• •56, pour les journaux. */
    public static function masquer(string $numero): string
    {
        return substr($numero, 0, 7).'•••••'.substr($numero, -2);
    }
}
