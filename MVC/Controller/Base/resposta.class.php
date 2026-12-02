<?php
// Respostas JSON da API. Todo método encerra a requisição.
class Resposta
{
    public static function sucesso(array $dados = [], int $status = 200): void
    {
        self::enviar(['ok' => true] + $dados, $status);
    }

    public static function erro(int $status, string $mensagem, array $extras = []): void
    {
        self::enviar(['ok' => false, 'erro' => $mensagem] + $extras, $status);
    }

    private static function enviar(array $corpo, int $status): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
