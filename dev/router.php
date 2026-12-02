<?php
// Roteador do servidor embutido do PHP (só desenvolvimento). Em produção quem faz isso é o .htaccess.
// Uso: php -S 127.0.0.1:8000 -t . dev/router.php
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$pastasInternas = '#^/(config|logs|sql|install|dev|frontend|MVC/Model|MVC/View|MVC/Controller/Base)(/|$)|/\.|^/uploads/.*\.ph#i';
if (preg_match($pastasInternas, $caminho)) {
    http_response_code(403);
    exit('Acesso negado.');
}
if ($caminho !== '/' && is_file(__DIR__ . '/..' . $caminho)) {
    return false; // arquivo real: o servidor entrega
}
require __DIR__ . '/../index.php';
