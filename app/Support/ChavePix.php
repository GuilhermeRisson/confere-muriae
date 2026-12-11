<?php

namespace App\Support;
use App\Support\Documento;
use App\Support\Telefone;

final class ChavePix
{
    public static function normalizar(string $entrada): ?array
    {

        $entrada = trim($entrada);
        if(!$entrada){
            return null;
        }

        if (str_contains($entrada, '@')) {
            $email = mb_strtolower($entrada);
            if(filter_var($email,FILTER_VALIDATE_EMAIL)){
                return ['tipo' => 'email', 'valor' => $email];
            }else {
                return null;
            }
        }

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $entrada)) {
            return ['tipo' => 'aleatoria', 'valor' => strtolower($entrada)];
        }

        if (str_starts_with($entrada, '+')) {
            if(Telefone::normalizar($entrada)){
                return ['tipo' => 'telefone', 'valor' => Telefone::normalizar($entrada)];
            }else{
                return null;
            }
        }

        $doc = Documento::normalizar($entrada);
        if ($doc !== null) {
            return ['tipo' => strlen($doc) === 11 ? 'cpf' : 'cnpj', 'valor' => $doc];
        }

        $telefone = Telefone::normalizar($entrada, null);

        if ($telefone !== null && $telefone !== '') {
            return ['tipo' => 'telefone', 'valor' => $telefone];
        }

        return null;
    }
}
