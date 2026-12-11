<?php

namespace App\Support;

final class Telefone
{

    public static function normalizar(string $entrada, ?string $dddPadrao = null): ?string
    {
        if (preg_match('/[\p{L}@]/u', $entrada)) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', $entrada);
        $tamanho = strlen($digitos);

        if (str_starts_with($digitos, '55') && ($tamanho === 12 || $tamanho === 13)) {
            $digitos = substr($digitos, 2);
        } elseif (str_starts_with($digitos, '0') && ($tamanho === 11 || $tamanho === 12)) {
            $digitos = substr($digitos, 1);
        }

        $tamanho = strlen($digitos);
        if ($tamanho === 8 || $tamanho === 9) {
            if ($dddPadrao === null) {
                return null;
            }
            $digitos = preg_replace('/\D/', '', $dddPadrao) . $digitos;
        }

        $tamanho = strlen($digitos);
        if ($tamanho !== 10 && $tamanho !== 11) {
            return null;
        }

        $ddd = substr($digitos, 0, 2);
        if (!preg_match('/^[1-9]{2}$/', $ddd)) {
            return null;
        }

        $numero = substr($digitos, 2);
        $primeiroDigito = $numero[0];

        if (strlen($numero) === 8) {
            if (in_array($primeiroDigito, ['6', '7', '8', '9'], true)) {
                $numero = '9' . $numero;
            } elseif (!in_array($primeiroDigito, ['2', '3', '4', '5'], true)) {
                return null;
            }
        } else { 
            if ($primeiroDigito !== '9') {
                return null;
            }
        }

        return '+55' . $ddd . $numero;
    }
}
