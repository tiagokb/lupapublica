<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fontes de dados da Câmara dos Deputados
    |--------------------------------------------------------------------------
    |
    | A API REST é usada para cadastros pequenos (deputados, partidos) e para
    | completar proposições. Votações, votos, proposições e despesas vêm dos
    | arquivos anuais completos, que a Câmara regenera todo dia de madrugada.
    |
    */

    'api_url' => env('CAMARA_API_URL', 'https://dadosabertos.camara.leg.br/api/v2'),

    'arquivos_url' => env('CAMARA_ARQUIVOS_URL', 'https://dadosabertos.camara.leg.br/arquivos'),

    'cotas_url' => env('CAMARA_COTAS_URL', 'https://www.camara.leg.br/cotas'),

    /*
    |--------------------------------------------------------------------------
    | Período importado
    |--------------------------------------------------------------------------
    |
    | Primeiro ano cujos arquivos anuais são importados. 2023 é o início da 57ª
    | legislatura. Proposições mais antigas votadas depois disso são buscadas
    | uma a uma na API.
    |
    */

    'ano_inicial' => (int) env('CAMARA_ANO_INICIAL', 2023),

    /*
    |--------------------------------------------------------------------------
    | Limites
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('CAMARA_TIMEOUT', 60),

    'timeout_download' => (int) env('CAMARA_TIMEOUT_DOWNLOAD', 600),

    'proposicoes_por_complemento' => (int) env('CAMARA_PROPOSICOES_POR_COMPLEMENTO', 200),

    'tramitacoes_por_execucao' => (int) env('CAMARA_TRAMITACOES_POR_EXECUCAO', 1500),

];
