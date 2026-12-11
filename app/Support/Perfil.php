<?php

namespace App\Support;


final class Perfil
{

    public static function pareceHandle(string $entrada): bool
    {
        $e = trim($entrada);

        return str_starts_with($e, '@')
            || (bool) preg_match('#(instagram\.com|tiktok\.com)/#i', $e);
    }

    public static function normalizar(string $entrada): ?string
    {
        $e = trim($entrada);

        if (preg_match('#(?:instagram\.com|tiktok\.com)/@?([^/?\#\s]+)#i', $e, $m)) {
            $e = $m[1];
        }

        $e = mb_strtolower(ltrim($e, '@'));

        return preg_match('/^[a-z0-9._]{1,30}$/', $e) ? $e : null;
    }

    public static function esqueleto(string $handle): string
    {
        $h = mb_strtolower($handle);
        $h = str_replace(['.', '_'], '', $h);

        $h = str_replace(['rn', 'vv'], ['m', 'w'], $h);

        return strtr($h, [
            '0' => 'o',
            '1' => 'l',
            'i' => 'l',
            '3' => 'e',
            '4' => 'a',
            '5' => 's',
            '7' => 't',
            '8' => 'b',
        ]);
    }

    public static function parecido(string $a, string $b): bool
    {
        if ($a === $b) {
            return false;
        }

        $ea = self::esqueleto($a);
        $eb = self::esqueleto($b);

        if ($ea === $eb) {
            return true;
        }

        return min(strlen($ea), strlen($eb)) >= 6 && levenshtein($ea, $eb) <= 1;
    }
}
