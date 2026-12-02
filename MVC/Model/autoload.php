<?php
// Carrega cada classe do arquivo "nomedaclasse.class.php" na primeira vez que ela é usada.
require_once __DIR__ . '/Classes/crud.trait.php';

spl_autoload_register(function (string $nomeDaClasse) {
    $pastas = [__DIR__ . '/Classes/', __DIR__ . '/Engine/', __DIR__ . '/../Controller/Base/', __DIR__ . '/../View/'];
    foreach ($pastas as $pasta) {
        $arquivo = $pasta . strtolower($nomeDaClasse) . '.class.php';
        if (is_file($arquivo)) {
            require_once $arquivo;
            return;
        }
    }
});
