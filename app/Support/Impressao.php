<?php

namespace App\Support;

use RuntimeException;

/**
 * Impressão digital de um dado sensível (CPF, telefone, chave Pix).
 *
 * É um HMAC-SHA256: o mesmo dado + o mesmo segredo sempre dão a mesma impressão,
 * então dá para procurar no banco. Mas sem o segredo não dá para voltar ao dado,
 * nem testar todos os telefones possíveis (seria fácil com um sha256 puro,
 * porque existem "só" alguns bilhões de telefones).
 *
 * IMPORTANTE: o valor passado aqui já tem que estar NORMALIZADO.
 * "(32) 99999-1234" e "+5532999991234" são o mesmo telefone, mas geram
 * impressões diferentes se você esquecer de normalizar antes.
 */
final class Impressao
{
    public static function de(string $tipo, string $valorNormalizado): string
    {
        $segredo = config('confere.segredo_impressao');

        if (empty($segredo)) {
            throw new RuntimeException('Defina CONFERE_SEGREDO no .env');
        }

        return hash_hmac('sha256', $tipo.'|'.$valorNormalizado, $segredo);
    }
}
