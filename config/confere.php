<?php

return [
    /*
     * Segredo usado nas impressões (HMAC) de documentos e canais.
     * Sem ele, alguém com uma cópia do banco poderia testar todos os CPFs
     * e telefones possíveis e descobrir os valores. Guarde fora do repositório.
     */
    'segredo_impressao' => env('CONFERE_SEGREDO'),

    // DDD usado quando o cidadão digita o número sem DDD.
    'ddd_padrao' => env('CONFERE_DDD_PADRAO', '32'),

    // Por quantos dias um canal recém-verificado aparece como "canal novo".
    'dias_canal_novo' => 7,

    // Consultas por minuto por IP na rota pública.
    'consultas_por_minuto' => 10,

    /*
     * Chave mestra dos documentos de verificação (fotos de documento, selfie,
     * alvará). 32 bytes em base64. Ela NÃO cifra os arquivos diretamente:
     * cada arquivo tem a sua própria chave, e é essa chave do arquivo que
     * fica cifrada com a mestra (criptografia em envelope).
     *
     * É uma chave diferente do APP_KEY e do CONFERE_SEGREDO de propósito:
     * vazar uma não abre o que a outra protege.
     */
    'chave_documentos' => env('CONFERE_CHAVE_DOCUMENTOS'),

    // Versão da chave mestra atual. Suba o número quando trocar a chave.
    'versao_chave_documentos' => (int) env('CONFERE_VERSAO_CHAVE_DOCUMENTOS', 1),

    // Chaves antigas, mantidas só até rodar `php artisan documentos:rotacionar-chave`.
    'chaves_documentos_antigas' => array_filter([
        1 => env('CONFERE_CHAVE_DOCUMENTOS_V1'),
        2 => env('CONFERE_CHAVE_DOCUMENTOS_V2'),
        3 => env('CONFERE_CHAVE_DOCUMENTOS_V3'),
    ]),

    // Dias que um documento pode ficar guardado antes de ser apagado de vez.
    'dias_retencao_documentos' => 30,

    // Upload: tipos aceitos e tamanho máximo (em KB).
    'documentos_tipos_aceitos' => ['image/jpeg', 'image/png', 'application/pdf'],
    'documentos_tamanho_maximo_kb' => 8192,
];
