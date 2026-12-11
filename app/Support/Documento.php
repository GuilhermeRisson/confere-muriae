<?php

namespace App\Support;

/**
 * GUIA 1 de 5 — Validação de CPF e CNPJ
 * Testes: php artisan test --filter=DocumentoTest
 *
 * Por que existe: é o nível 1 da verificação. Mas lembre: um CPF válido só
 * prova que o NÚMERO é bem formado, não que pertence a quem está se
 * cadastrando. Isso é trabalho dos outros níveis (selfie, quadro de sócios).
 */
final class Documento
{
    /**
     * GUIA: CPF tem 11 dígitos, os 2 últimos são dígitos verificadores (DV).
     *
     * 1. Tire tudo que não for dígito (preg_replace com \D).
     * 2. Recuse se não tiver 11 dígitos.
     * 3. Recuse se todos os dígitos forem iguais (111.111.111-11 passa na conta,
     *    mas a Receita não usa). Dica: regex /^(\d)\1{10}$/
     * 4. Primeiro DV: multiplique os 9 primeiros dígitos por 10, 9, 8 ... 2,
     *    some tudo. DV = (soma * 10) % 11, e se der 10 vira 0.
     * 5. Segundo DV: igual, com os 10 primeiros dígitos e pesos 11, 10 ... 2.
     * 6. Compare com os dígitos 10 e 11.
     *
     * Dica: os passos 4 e 5 são o mesmo laço com tamanhos diferentes.
     */
    public static function cpfValido(string $cpf): bool
    {
        // TODO: implemente seguindo o GUIA acima
        return false;
    }

    /**
     * GUIA: CNPJ tem 14 posições. Desde julho de 2026 a Receita emite CNPJ
     * ALFANUMÉRICO: as 12 primeiras posições podem ter letras (A-Z), os 2 DVs
     * continuam sendo números. Ex: 12.ABC.345/01DE-35 é válido.
     *
     * 1. Tire . / - e espaços, e passe para maiúsculo (strtoupper).
     * 2. Formato: 12 caracteres [0-9A-Z] seguidos de 2 dígitos. Recuse o resto.
     * 3. Recuse todos iguais (00.000.000/0000-00).
     * 4. Valor de cada caractere = ord($c) - 48. Para dígitos dá o próprio
     *    número ('7' → 7); para letras, 'A' → 17, 'B' → 18 e assim por diante.
     *    É isso que faz o mesmo cálculo servir para os dois formatos.
     * 5. Primeiro DV: pesos [5,4,3,2,9,8,7,6,5,4,3,2] nas 12 primeiras posições.
     *    resto = soma % 11; DV = resto < 2 ? 0 : 11 - resto.
     * 6. Segundo DV: pesos [6,5,4,3,2,9,8,7,6,5,4,3,2] nas 13 primeiras.
     */
    public static function cnpjValido(string $cnpj): bool
    {
        // TODO: implemente seguindo o GUIA acima
        return false;
    }

    /**
     * GUIA: devolve o documento sem máscara e em maiúsculo se for CPF ou CNPJ
     * válido, senão null. Use as duas funções acima.
     */
    public static function normalizar(string $documento): ?string
    {
        
        return strtoupper(str_replace(['.', '/', '-', ' '], '', $documento));
    }
}
