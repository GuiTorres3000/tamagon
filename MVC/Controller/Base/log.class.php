<?php
class Log
{
    const LINHAS_GUARDADAS_NO_BANCO = 5000;

    public static function registrar(string $mensagem): void
    {
        $data = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'terminal';
        if (Config::guardaNoBanco() && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }
        $usuario = $_SESSION['id_usuario'] ?? '-';
        $linha = "$data | $ip | usuário $usuario | " . str_replace(["\r", "\n"], ' ', $mensagem);

        try {
            if (Config::guardaNoBanco()) {
                Conexao::executar('INSERT INTO logs (linha) VALUES (?)', [mb_substr($linha, 0, 600)]);
                if (random_int(1, 200) === 1) {
                    self::limparAntigas();
                }
            } else {
                file_put_contents(self::arquivo(), $linha . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        } catch (Throwable) {
        }
    }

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
        if (Config::guardaNoBanco()) {
            return array_column(Conexao::buscarTodos('SELECT linha FROM logs ORDER BY id_log DESC LIMIT ' . max(1, $quantidade)), 'linha');
        }
        if (!is_file(self::arquivo())) {
            return [];
        }
        $linhas = file(self::arquivo(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_reverse(array_slice($linhas, -$quantidade));
    }

    private static function limparAntigas(): void
    {
        Conexao::executar(
            'DELETE FROM logs WHERE id_log < (SELECT corte FROM (SELECT id_log AS corte FROM logs ORDER BY id_log DESC LIMIT 1 OFFSET ' . (self::LINHAS_GUARDADAS_NO_BANCO - 1) . ') AS ultimas)'
        );
    }

    private static function arquivo(): string
    {
        return RAIZ_DO_PROJETO . '/logs/app.log';
    }
}
