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
];
