<?php
$raiz = dirname(__DIR__);
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($caminho === '/instalar-banco') {
    require $raiz . '/sql/instalar.php';
    return;
}

if (preg_match('#^/MVC/Controller/([A-Za-z]+Controller)\.class\.php$#', $caminho, $partes)) {
    $controller = $raiz . '/MVC/Controller/' . $partes[1] . '.class.php';
    if (is_file($controller)) {
        require $controller;
        return;
    }
}
require $raiz . '/index.php';
