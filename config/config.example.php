<?php
// Copie para config/config.php e preencha. O config.php não vai para o git.
return [
    'app' => [
        'url'      => 'https://seu-dominio.com.br/tamagon', // sem barra no final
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
        'driver'               => 'mail', // 'mail' envia de verdade; 'arquivo' grava em logs/email.log
        'remetente'            => 'nao-responda@seu-dominio.com.br',
        'destinatario_contato' => 'voce@seu-dominio.com.br',
    ],
    'llm' => [
        'chave'           => '', // chave do Google AI Studio. Vazia = texto local de reserva
        'modelo'          => 'gemini-3.1-flash-lite',
        'url_base'        => 'https://generativelanguage.googleapis.com/v1beta',
        'limite_por_hora' => 60,
    ],
];
