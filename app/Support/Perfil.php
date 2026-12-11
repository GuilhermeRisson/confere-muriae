<?php

namespace App\Support;

/**
 * GUIA 4 de 5 — Perfis de rede social e detecção de "@ parecido"
 * Testes: php artisan test --filter=PerfilTest
 *
 * Esta é a parte mais "segurança" do projeto. Golpista cria @fulano.veiculos,
 * @fulanovelculos (l no lugar de i) ou @fulan0veiculos (zero no lugar de o)
 * para imitar o @fulanoveiculos verdadeiro. No celular, a olho nu, passa.
 * A técnica tem nome: ataque de HOMÓGLIFOS (caracteres que parecem iguais).
 */
final class Perfil
{
    /**
     * GUIA: a entrada é um perfil se começa com '@' ou contém
     * 'instagram.com/' ou 'tiktok.com/'. Atenção: "fulano@gmail.com" tem @,
     * mas não no começo. Isso é e-mail, não perfil.
     */
    public static function pareceHandle(string $entrada): bool
    {
        // TODO
        return false;
    }

    /**
     * GUIA: deixa o @ no formato que guardamos: sem @, minúsculo.
     *
     * 1. trim().
     * 2. Se for link (instagram.com/fulano/ ou tiktok.com/@fulano?x=1),
     *    extraia só o nome. Dica: preg_match com um grupo de captura
     *    '#(?:instagram\.com|tiktok\.com)/@?([^/?\#\s]+)#i'
     * 3. Tire o @ do começo (ltrim) e passe para minúsculo.
     * 4. Valide: só [a-z0-9._], de 1 a 30 caracteres. Inválido → null.
     */
    public static function normalizar(string $entrada): ?string
    {
        // TODO
        return null;
    }

    /**
     * GUIA: o "esqueleto" é a versão do @ que ignora os truques visuais.
     * Dois @ com o mesmo esqueleto parecem iguais para um humano.
     *
     * 1. Minúsculo.
     * 2. Remova '.' e '_'.
     * 3. Troque sequências: 'rn' → 'm', 'vv' → 'w'  (faça ANTES do passo 4)
     * 4. Troque caracteres (strtr com array):
     *    '0'→'o', '1'→'l', 'i'→'l', '3'→'e', '4'→'a', '5'→'s', '7'→'t', '8'→'b'
     *
     * Ex: 'Fulan0.ve1culos' → 'fulanovelculos'
     */
    public static function esqueleto(string $handle): string
    {
        // TODO
        return $handle;
    }

    /**
     * GUIA: $a imita $b?
     *
     * 1. Se forem idênticos, NÃO é parecido (é o próprio oficial): false.
     * 2. Esqueletos iguais → true.
     * 3. Se os dois esqueletos têm pelo menos 6 caracteres e a distância de
     *    edição entre eles é no máximo 1 → true. Dica: levenshtein() do PHP.
     *    (O mínimo de 6 evita acusar "jose" x "josi": nome curto gera falso alarme.)
     * 4. Senão, false.
     */
    public static function parecido(string $a, string $b): bool
    {
        // TODO
        return false;
    }
}
