<?php
define('RAIZ_DO_PROJETO', realpath(__DIR__ . '/..'));
require_once RAIZ_DO_PROJETO . '/MVC/Model/autoload.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(int $status, array $corpo): void
{
    http_response_code($status);
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['ok' => false, 'erro' => 'Use POST.']);
}
$nomeDoBanco = (string)Config::valor('banco.nome');
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $nomeDoBanco)) {
    responder(500, ['ok' => false, 'erro' => 'Nome de banco inválido no config.']);
}

try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', Config::valor('banco.host'), Config::valor('banco.porta', 3306)),
        Config::valor('banco.usuario'), Config::valor('banco.senha'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC] + Conexao::opcoesDeSsl());

    $consulta = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
    $consulta->execute([$nomeDoBanco, 'usuarios']);
    $jaInstalado = (int)$consulta->fetchColumn() > 0;

    $pedido = json_decode((string)file_get_contents('php://input'), true);
    if (is_array($pedido) && isset($pedido['promover'])) {
        $email = mb_strtolower(trim((string)$pedido['promover']));
        $emailDoDono = mb_strtolower(trim((string)Config::valor('email.destinatario_contato', '')));
        if (!$jaInstalado || $email === '' || $email !== $emailDoDono) {
            responder(403, ['ok' => false, 'erro' => 'Só a conta do e-mail do dono pode ser promovida.']);
        }
        $pdo->exec("USE `$nomeDoBanco`");
        if ((int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE papel = 'admin'")->fetchColumn() > 0) {
            responder(409, ['ok' => false, 'erro' => 'Já existe um administrador. Nada foi alterado.']);
        }
        $promover = $pdo->prepare("UPDATE usuarios SET papel = 'admin' WHERE email = ?");
        $promover->execute([$email]);
        responder($promover->rowCount() ? 200 : 404, ['ok' => (bool)$promover->rowCount(), 'mensagem' => $promover->rowCount() ? 'Conta promovida a administrador.' : 'Conta não encontrada. Cadastre-se no site primeiro.']);
    }

    if ($jaInstalado) {
        responder(409, ['ok' => false, 'erro' => 'O banco já está instalado. Nada foi alterado.']);
    }
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$nomeDoBanco` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$nomeDoBanco`");

    $sql = str_replace("\r\n", "\n", file_get_contents(__DIR__ . '/tamagon.sql'));
    $sql = preg_replace('/^(LOCK TABLES|UNLOCK TABLES).*$/m', '', $sql);
    $sql = preg_replace('/(AUTO_INCREMENT,\n(?:.*\n)*?\) ENGINE=[^;\n]+);/', '$1 /*T![auto_id_cache] AUTO_ID_CACHE=1 */;', $sql);
    $executados = 0;
    foreach (preg_split('/;\s*\n/', $sql) as $comando) {
        $comando = trim(preg_replace('/^--.*$/m', '', $comando));
        if ($comando !== '') {
            $pdo->exec($comando);
            $executados++;
        }
    }
    responder(200, ['ok' => true, 'comandos' => $executados, 'tabelas' => $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)]);
} catch (Throwable $erro) {
    error_log('Tamagon instalador: ' . $erro->getMessage());
    responder(500, ['ok' => false, 'erro' => 'Falhou. Veja os logs da Vercel.']);
}
