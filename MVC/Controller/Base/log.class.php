<?php
// Log em texto puro: uma linha por ação, em logs/app.log.
// Formato: data | ip | usuário | mensagem
class Log
{
    public static function registrar(string $mensagem): void
    {
        $data = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'terminal';
        $usuario = $_SESSION['id_usuario'] ?? '-';
        $mensagemEmUmaLinha = str_replace(["\r", "\n"], ' ', $mensagem);

        file_put_contents(self::arquivo(), "$data | $ip | usuário $usuario | $mensagemEmUmaLinha" . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    // Chamado automaticamente no fim de cada requisição (ver bootstrap.php)
    public static function registrarRequisicao(): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'] ?? '';
        $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $comando = preg_replace('/[^A-Za-z]/', '', (string)($_GET['command'] ?? ''));
        $rota = $comando ? "$caminho?command=$comando" : $caminho;

        self::registrar("$metodo $rota -> " . http_response_code());
    }

    public static function ultimasLinhas(int $quantidade): array
    {
        if (!is_file(self::arquivo())) {
            return [];
        }
        $linhas = file(self::arquivo(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_reverse(array_slice($linhas, -$quantidade));
    }

    private static function arquivo(): string
    {
        return RAIZ_DO_PROJETO . '/logs/app.log';
    }
}
