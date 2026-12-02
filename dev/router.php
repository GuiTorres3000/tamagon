<?php
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$pastasInternas = '#^/(config|logs|sql|install|dev|frontend|MVC/Model|MVC/View|MVC/Controller/Base)(/|$)|/\.|^/uploads/.*\.ph#i';
if (preg_match($pastasInternas, $caminho)) {
    http_response_code(403);
    exit('Acesso negado.');
}
if ($caminho !== '/' && is_file(__DIR__ . '/..' . $caminho)) {
    return false;
}
require __DIR__ . '/../index.php';
