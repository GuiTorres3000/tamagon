<?php

define('RAIZ_DO_PROJETO', realpath(__DIR__ . '/../../..'));
require_once RAIZ_DO_PROJETO . '/MVC/Model/autoload.php';

date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');

set_exception_handler(function (Throwable $erro) {
    if ($erro instanceof ValidacaoException) {
        Resposta::erro(422, $erro->getMessage(), ['erros' => $erro->erros]);
    }
    $descricao = 'ERRO ' . get_class($erro) . ': ' . $erro->getMessage() . ' (' . basename($erro->getFile()) . ':' . $erro->getLine() . ')';
    error_log('Tamagon ' . $descricao);
    Log::registrar($descricao);
    Resposta::erro(500, 'Erro interno. Tente novamente em instantes.');
});

if (PHP_SAPI !== 'cli') {
    Sessao::iniciar();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    register_shutdown_function([Log::class, 'registrarRequisicao']);
}
