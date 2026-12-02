<?php
// Sessão do usuário, permissões e proteção CSRF.
class Sessao
{
    private const TEMPO_MAXIMO_PARADO = 7200; // 2 horas

    public static function iniciar(): void
    {
        $usandoHttps = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        ini_set('session.use_strict_mode', '1');
        session_name('TAMAGON');
        session_set_cookie_params(['path' => '/', 'secure' => $usandoHttps, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();

        $ultimoAcesso = $_SESSION['ultimo_acesso'] ?? time();
        if (time() - $ultimoAcesso > self::TEMPO_MAXIMO_PARADO) {
            $_SESSION = [];
        }
        $_SESSION['ultimo_acesso'] = time();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function entrar(array $usuario): void
    {
        session_regenerate_id(true); // evita fixação de sessão
        $_SESSION['id_usuario'] = (int)$usuario['id_usuario'];
        $_SESSION['papel'] = $usuario['papel'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function sair(): void
    {
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/']);
        session_destroy();
    }

    public static function idDoUsuario(): ?int
    {
        return isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : null;
    }

    public static function tokenCsrf(): string
    {
        return $_SESSION['csrf'] ?? '';
    }

    public static function exigirLogin(): int
    {
        $idDoUsuario = self::idDoUsuario();
        if ($idDoUsuario === null) {
            Resposta::erro(401, 'Faça login para continuar.');
        }
        return $idDoUsuario;
    }

    public static function exigirAdmin(): int
    {
        $idDoUsuario = self::exigirLogin();
        if (($_SESSION['papel'] ?? '') !== 'admin') {
            Log::registrar('acesso negado: área de admin');
            Resposta::erro(403, 'Acesso restrito a administradores.');
        }
        return $idDoUsuario;
    }

    // Toda ação que altera dados: só POST e com o token CSRF da sessão
    public static function exigirEscrita(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            Resposta::erro(405, 'Use POST para esta ação.');
        }
        $tokenRecebido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
        if (!is_string($tokenRecebido) || !hash_equals(self::tokenCsrf(), $tokenRecebido)) {
            Log::registrar('token CSRF inválido');
            Resposta::erro(403, 'Sessão expirada. Recarregue a página e tente de novo.');
        }
    }

    // Limite simples por sessão: no máximo $maximo usos a cada $segundos
    public static function dentroDoLimite(string $acao, int $maximo, int $segundos): bool
    {
        $agora = time();
        $usosRecentes = array_filter($_SESSION['limites'][$acao] ?? [], fn($momento) => $agora - $momento < $segundos);
        if (count($usosRecentes) >= $maximo) {
            return false;
        }
        $usosRecentes[] = $agora;
        $_SESSION['limites'][$acao] = array_values($usosRecentes);
        return true;
    }
}
