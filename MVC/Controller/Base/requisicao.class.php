<?php
// Leitura da requisição: comando da URL e dados do corpo (JSON do React ou formulário com arquivo).
class Requisicao
{
    public static function comando(): string
    {
        return (string)($_GET['command'] ?? '');
    }

    public static function dados(): array
    {
        $tipoDoConteudo = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($tipoDoConteudo, 'application/json') === false) {
            return $_POST;
        }
        $corpo = file_get_contents('php://input', false, null, 0, 65536);
        $dados = json_decode($corpo ?: '', true);
        return is_array($dados) ? $dados : [];
    }

    public static function parametroInteiro(string $nome): int
    {
        return (int)($_GET[$nome] ?? 0);
    }
}
