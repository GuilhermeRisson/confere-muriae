<?php

namespace App\Support;

final class Documento
{
    private static function limpar(string $documento): string
    {
        return strtoupper(str_replace(['.', '/', '-', ' '], '', $documento));
    }

    public static function cpfValido(string $cpf): bool
    {
        $cpf = self::limpar($cpf);

        if (! preg_match('/^\d{11}$/', $cpf)) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 9; $i++) {
            $soma += (int) $cpf[$i] * (10 - $i);
        }
        $dv1 = ($soma * 10) % 11;
        if ($dv1 === 10) {
            $dv1 = 0;
        }

        $soma = 0;
        for ($i = 0; $i < 10; $i++) {
            $soma += (int) $cpf[$i] * (11 - $i);
        }
        $dv2 = ($soma * 10) % 11;
        if ($dv2 === 10) {
            $dv2 = 0;
        }

        return (int) $cpf[9] === $dv1 && (int) $cpf[10] === $dv2;
    }

    public static function cnpjValido(string $cnpj): bool
    {
        $cnpj = self::limpar($cnpj);

        if (! preg_match('/^[0-9A-Z]{12}\d{2}$/', $cnpj)) {
            return false;
        }

        if (preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }

        $pesos1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $pesos2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $soma = 0;
        for ($i = 0; $i < 12; $i++) {
            $soma += (ord($cnpj[$i]) - 48) * $pesos1[$i];
        }
        $resto = $soma % 11;
        $dv1 = $resto < 2 ? 0 : 11 - $resto;

        if ((int) $cnpj[12] !== $dv1) {
            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 13; $i++) {
            $soma += (ord($cnpj[$i]) - 48) * $pesos2[$i];
        }
        $resto = $soma % 11;
        $dv2 = $resto < 2 ? 0 : 11 - $resto;

        return (int) $cnpj[13] === $dv2;
    }

    public static function normalizar(string $documento): ?string
    {
        $doc = self::limpar($documento);

        if (strlen($doc) === 11 && self::cpfValido($doc)) {
            return $doc;
        }

        if (strlen($doc) === 14 && self::cnpjValido($doc)) {
            return $doc;
        }

        return null;
    }
}