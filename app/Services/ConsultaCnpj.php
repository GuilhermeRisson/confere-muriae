<?php

namespace App\Services;

use App\Models\Vendedor;
use App\Support\Documento;
use App\Support\Impressao;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Consulta pública de CNPJ (BrasilAPI, dados da Receita Federal).
 *
 * Como o banco não guarda o CNPJ, o analista digita o número que está no
 * contrato social. Antes de consultar, conferimos se ele bate com a impressão
 * do cadastro: assim a tela não vira uma consulta de CNPJ qualquer e ainda
 * prova que o documento enviado é da mesma empresa cadastrada.
 */
final class ConsultaCnpj
{
    public const URL = 'https://brasilapi.com.br/api/cnpj/v1/';

    /** @return array{razao_social:string, nome_fantasia:?string, situacao:string, abertura:?string, municipio:?string, uf:?string, socios:list<string>} */
    public function consultar(Vendedor $vendedor, string $cnpjDigitado): array
    {
        $cnpj = Documento::normalizar($cnpjDigitado);

        if ($cnpj === null || strlen($cnpj) !== 14) {
            throw new RuntimeException('CNPJ inválido.');
        }

        if (! hash_equals($vendedor->documento_impressao, Impressao::de('documento', $cnpj))) {
            throw new RuntimeException('Este CNPJ não é o mesmo do cadastro.');
        }

        $resposta = Http::timeout(10)->acceptJson()->get(self::URL.$cnpj);

        if ($resposta->status() === 404) {
            throw new RuntimeException('CNPJ não encontrado na Receita.');
        }

        if (! $resposta->successful()) {
            throw new RuntimeException('A consulta de CNPJ está fora do ar. Tente de novo mais tarde.');
        }

        $d = $resposta->json();

        return [
            'razao_social' => (string) ($d['razao_social'] ?? ''),
            'nome_fantasia' => $d['nome_fantasia'] ?? null,
            'situacao' => (string) ($d['descricao_situacao_cadastral'] ?? 'desconhecida'),
            'abertura' => $d['data_inicio_atividade'] ?? null,
            'municipio' => $d['municipio'] ?? null,
            'uf' => $d['uf'] ?? null,
            'socios' => array_values(array_map(fn ($s) => (string) ($s['nome_socio'] ?? ''), $d['qsa'] ?? [])),
        ];
    }
}
