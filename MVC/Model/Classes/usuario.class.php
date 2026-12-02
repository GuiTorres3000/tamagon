<?php
class Usuario
{
    const MOEDAS_INICIAIS = 120;
    const TENTATIVAS_ANTES_DO_BLOQUEIO = 5;
    const MINUTOS_DE_BLOQUEIO = 5;

    // Só o que pode ir para o navegador (nunca hash de senha ou token)
    public static function dadosPublicos(array $usuario): array
    {
        return [
            'id_usuario'  => (int)$usuario['id_usuario'],
            'nome'        => $usuario['nome'],
            'email'       => $usuario['email'],
            'foto'        => $usuario['foto'] ? 'uploads/' . $usuario['foto'] : null,
            'papel'       => $usuario['papel'],
            'moedas'      => (int)$usuario['moedas'],
            'arena_max'   => (int)$usuario['arena_max'],
            'codigo_time' => $usuario['codigo_time'],
        ];
    }

    public static function buscarPorId(int $idUsuario): ?array
    {
        return Conexao::buscarUm('SELECT * FROM usuarios WHERE id_usuario = ?', [$idUsuario]);
    }

    public static function buscarPorEmail(string $email): ?array
    {
        return Conexao::buscarUm('SELECT * FROM usuarios WHERE email = ?', [mb_strtolower($email)]);
    }

    public static function buscarPorCodigoDoTime(string $codigo): ?array
    {
        return Conexao::buscarUm('SELECT * FROM usuarios WHERE codigo_time = ?', [strtoupper($codigo)]);
    }

    // Cria a conta e o kit inicial (uma criatura de cada espécie, itens e moedas) numa transação só
    public static function cadastrar(string $nome, string $email, string $senha): int
    {
        if (self::buscarPorEmail($email)) {
            throw ValidacaoException::com('Este e-mail já está cadastrado.', 'email');
        }
        return Conexao::emTransacao(function () use ($nome, $email, $senha) {
            Conexao::executar(
                'INSERT INTO usuarios (nome, email, senha_hash, moedas, codigo_time, aceitou_termos_em) VALUES (?, ?, ?, ?, ?, NOW())',
                [$nome, mb_strtolower($email), password_hash($senha, PASSWORD_DEFAULT), self::MOEDAS_INICIAIS, self::novoCodigoDeTime()]
            );
            $idUsuario = Conexao::ultimoId();

            foreach (array_values(Especie::listarTodos()) as $posicao => $especie) {
                $entraNoTime = $posicao < Criatura::TAMANHO_DO_TIME;
                Criatura::criar($idUsuario, $especie, $especie['nome'], $entraNoTime, $entraNoTime ? $posicao : 0);
            }
            Pedido::darPresente($idUsuario, ['Biscoito' => 3, 'Soneca' => 2]);
            return $idUsuario;
        });
    }

    // Código de 8 caracteres sem letras parecidas (sem O/0, I/1)
    private static function novoCodigoDeTime(): string
    {
        $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $codigo = '';
            for ($posicao = 0; $posicao < 8; $posicao++) {
                $codigo .= $letras[random_int(0, strlen($letras) - 1)];
            }
        } while (self::buscarPorCodigoDoTime($codigo));
        return $codigo;
    }

    public static function atualizarNome(int $idUsuario, string $nome): void
    {
        Conexao::executar('UPDATE usuarios SET nome = ? WHERE id_usuario = ?', [$nome, $idUsuario]);
    }

    // Retorna o nome do arquivo da foto anterior (para apagar)
    public static function atualizarFoto(int $idUsuario, string $arquivo): ?string
    {
        $fotoAnterior = self::buscarPorId($idUsuario)['foto'] ?? null;
        Conexao::executar('UPDATE usuarios SET foto = ? WHERE id_usuario = ?', [$arquivo, $idUsuario]);
        return $fotoAnterior;
    }

    public static function adicionarMoedas(int $idUsuario, int $moedas): void
    {
        Conexao::executar('UPDATE usuarios SET moedas = moedas + ? WHERE id_usuario = ?', [$moedas, $idUsuario]);
    }

    // ---------- proteção contra força bruta ----------
    public static function estaBloqueado(array $usuario): bool
    {
        return (bool)Conexao::buscarUm('SELECT 1 FROM usuarios WHERE id_usuario = ? AND bloqueado_ate > NOW()', [$usuario['id_usuario']]);
    }

    public static function registrarFalhaDeLogin(int $idUsuario): void
    {
        // MySQL avalia da esquerda para a direita: "tentativas" já vem somado na segunda atribuição
        Conexao::executar(
            'UPDATE usuarios SET tentativas = tentativas + 1,
                bloqueado_ate = IF(tentativas >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), bloqueado_ate)
             WHERE id_usuario = ?',
            [self::TENTATIVAS_ANTES_DO_BLOQUEIO, self::MINUTOS_DE_BLOQUEIO, $idUsuario]
        );
    }

    public static function zerarFalhasDeLogin(int $idUsuario): void
    {
        Conexao::executar('UPDATE usuarios SET tentativas = 0, bloqueado_ate = NULL WHERE id_usuario = ?', [$idUsuario]);
    }

    public static function atualizarHashDaSenha(int $idUsuario, string $senha): void
    {
        Conexao::executar('UPDATE usuarios SET senha_hash = ? WHERE id_usuario = ?', [password_hash($senha, PASSWORD_DEFAULT), $idUsuario]);
    }

    // ---------- recuperação de senha: o banco guarda só o hash do token ----------
    public static function criarTokenDeRedefinicao(int $idUsuario): string
    {
        $token = bin2hex(random_bytes(32));
        Conexao::executar(
            'UPDATE usuarios SET reset_hash = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id_usuario = ?',
            [hash('sha256', $token), $idUsuario]
        );
        return $token;
    }

    public static function buscarPorTokenValido(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Conexao::buscarUm('SELECT * FROM usuarios WHERE reset_hash = ? AND reset_expira > NOW()', [hash('sha256', $token)]);
    }

    public static function redefinirSenha(string $token, string $novaSenha): bool
    {
        $usuario = self::buscarPorTokenValido($token);
        if (!$usuario) {
            return false;
        }
        Conexao::executar(
            'UPDATE usuarios SET senha_hash = ?, reset_hash = NULL, reset_expira = NULL, tentativas = 0, bloqueado_ate = NULL WHERE id_usuario = ?',
            [password_hash($novaSenha, PASSWORD_DEFAULT), $usuario['id_usuario']]
        );
        return true;
    }

    // Outro jogador que já montou um time (modo "desconhecido")
    public static function sortearOutroJogadorComTime(int $idUsuarioAtual): ?array
    {
        return Conexao::buscarUm(
            'SELECT u.* FROM usuarios u
             WHERE u.id_usuario <> ? AND EXISTS (SELECT 1 FROM criaturas c WHERE c.id_usuario = u.id_usuario AND c.no_time = 1)
             ORDER BY RAND() LIMIT 1',
            [$idUsuarioAtual]
        );
    }
}
