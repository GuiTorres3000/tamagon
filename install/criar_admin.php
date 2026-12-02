<?php
// Cria (ou promove) um administrador. Só roda no terminal.
// Uso: php install/criar_admin.php "Seu Nome" voce@email.com   (a senha é pedida, ou vem de TAMAGON_ADMIN_SENHA)
if (PHP_SAPI !== 'cli') {
    exit('Somente pelo terminal.');
}
require __DIR__ . '/../MVC/Controller/Base/bootstrap.php';

[, $nome, $email] = $argv + [null, null, null];
if (!$nome || !$email) {
    exit("Uso: php install/criar_admin.php \"Nome\" email@dominio.com\n");
}
$senha = getenv('TAMAGON_ADMIN_SENHA') ?: readline('Senha (mínimo 8, letras e números): ');

try {
    $dados = Validador::validar(['nome' => $nome, 'email' => $email, 'senha' => $senha], ['nome' => 'obrigatorio|texto:2:60', 'email' => 'obrigatorio|email', 'senha' => 'obrigatorio|senha']);
    $usuario = Usuario::buscarPorEmail($dados['email']);
    $idDoUsuario = $usuario ? (int)$usuario['id_usuario'] : Usuario::cadastrar($dados['nome'], $dados['email'], $dados['senha']);
    Conexao::executar("UPDATE usuarios SET papel = 'admin' WHERE id_usuario = ?", [$idDoUsuario]);
    echo "Administrador pronto: {$dados['email']} (id $idDoUsuario)\n";
} catch (ValidacaoException $erro) {
    foreach ($erro->erros as $campo => $mensagem) {
        echo "$campo: $mensagem\n";
    }
    exit(1);
}
