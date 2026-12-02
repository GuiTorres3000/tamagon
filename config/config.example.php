<?php
return [
    'app' => [
        'url'      => 'https://seu-dominio.com.br/tamagon',
        'ambiente' => 'producao',
    ],
    'banco' => [
        'host'    => 'localhost',
        'porta'   => 3306,
        'nome'    => 'SEU_BANCO',
        'usuario' => 'SEU_USUARIO',
        'senha'   => 'SUA_SENHA',
    ],
    'email' => [
        'driver'               => 'mail',
        'remetente'            => 'nao-responda@seu-dominio.com.br',
        'destinatario_contato' => 'voce@seu-dominio.com.br',
    ],
    'llm' => [
        'chave'           => '',
        'modelo'          => 'gemini-3.1-flash-lite',
        'url_base'        => 'https://generativelanguage.googleapis.com/v1beta',
        'limite_por_hora' => 60,
    ],
];
