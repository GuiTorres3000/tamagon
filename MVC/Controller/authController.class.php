<?php
require __DIR__ . '/Base/bootstrap.php';

class AuthController
{
    public function executar(string $comando): void
    {
        match ($comando) {
            'sessao'         => $this->sessao(),
            'cadastrar'      => $this->cadastrar(),
            'entrar'         => $this->entrar(),
            'sair'           => $this->sair(),
            'esqueciSenha'   => $this->esqueciSenha(),
            'validarToken'   => $this->validarToken(),
            'redefinirSenha' => $this->redefinirSenha(),
            default          => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    // Quem está logado + token CSRF para o React
    private function sessao(): void
    {
        $idDoUsuario = Sessao::idDoUsuario();
        $usuario = $idDoUsuario ? Usuario::buscarPorId($idDoUsuario) : null;
        Resposta::sucesso([
            'usuario'           => $usuario ? Usuario::dadosPublicos($usuario) : null,
            'itens_no_carrinho' => $usuario ? Pedido::quantidadeNoCarrinho($idDoUsuario) : 0,
            'csrf'              => Sessao::tokenCsrf(),
        ]);
    }

    private function cadastrar(): void
    {
        Sessao::exigirEscrita();
        if (!Sessao::dentroDoLimite('cadastro', 10, 3600)) {
            Resposta::erro(429, 'Muitas tentativas. Aguarde um pouco.');
        }
        $dados = Validador::validar(Requisicao::dados(), [
            'nome' => 'obrigatorio|texto:2:60', 'email' => 'obrigatorio|email', 'senha' => 'obrigatorio|senha',
            'confirmar_senha' => 'obrigatorio', 'aceitou_termos' => 'obrigatorio|opcoes:1,true,on',
        ]);
        Validador::exigirIguais($dados, 'senha', 'confirmar_senha');

        $idNovo = Usuario::cadastrar($dados['nome'], $dados['email'], $dados['senha']);
        $usuario = Usuario::buscarPorId($idNovo);
        Sessao::entrar($usuario);
        Log::registrar("cadastro do usuário $idNovo");
        Resposta::sucesso(['usuario' => Usuario::dadosPublicos($usuario), 'csrf' => Sessao::tokenCsrf()], 201);
    }

    private function entrar(): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['email' => 'obrigatorio|email', 'senha' => 'obrigatorio|texto:1:72']);
        $usuario = Usuario::buscarPorEmail($dados['email']);

        if ($usuario && Usuario::estaBloqueado($usuario)) {
            Log::registrar("login bloqueado do usuário {$usuario['id_usuario']}");
            Resposta::erro(429, 'Muitas tentativas. Tente novamente em alguns minutos.');
        }
        // Mesmo sem usuário, roda um hash para o tempo de resposta não revelar se o e-mail existe
        $hashParaConferir = $usuario['senha_hash'] ?? password_hash(random_bytes(8), PASSWORD_DEFAULT);
        if (!password_verify($dados['senha'], $hashParaConferir) || !$usuario) {
            if ($usuario) {
                Usuario::registrarFalhaDeLogin((int)$usuario['id_usuario']);
            }
            Log::registrar('login falhou');
            Resposta::erro(401, 'E-mail ou senha incorretos.');
        }

        if (password_needs_rehash($usuario['senha_hash'], PASSWORD_DEFAULT)) {
            Usuario::atualizarHashDaSenha((int)$usuario['id_usuario'], $dados['senha']);
        }
        Usuario::zerarFalhasDeLogin((int)$usuario['id_usuario']);
        Sessao::entrar($usuario);
        Log::registrar('login ok');
        Resposta::sucesso(['usuario' => Usuario::dadosPublicos($usuario), 'csrf' => Sessao::tokenCsrf()]);
    }

    private function sair(): void
    {
        Sessao::exigirEscrita();
        Log::registrar('logout');
        Sessao::sair();
        Resposta::sucesso();
    }

    // A resposta é sempre a mesma, exista o e-mail ou não
    private function esqueciSenha(): void
    {
        Sessao::exigirEscrita();
        if (!Sessao::dentroDoLimite('esqueci_senha', 5, 3600)) {
            Resposta::erro(429, 'Muitas solicitações. Tente de novo mais tarde.');
        }
        $dados = Validador::validar(Requisicao::dados(), ['email' => 'obrigatorio|email']);
        $usuario = Usuario::buscarPorEmail($dados['email']);
        if ($usuario) {
            $token = Usuario::criarTokenDeRedefinicao((int)$usuario['id_usuario']);
            $link = rtrim((string)Config::valor('app.url'), '/') . '/redefinir-senha?token=' . $token;
            Email::enviar($usuario['email'], 'Tamagon: redefinição de senha',
                "Olá, {$usuario['nome']}!\n\nPara criar uma nova senha, abra o link (vale por 1 hora):\n$link\n\nSe não foi você, ignore esta mensagem.");
            Log::registrar("pedido de nova senha do usuário {$usuario['id_usuario']}");
        }
        Resposta::sucesso(['mensagem' => 'Se o e-mail estiver cadastrado, você receberá as instruções em instantes.']);
    }

    private function validarToken(): void
    {
        $token = (string)($_GET['token'] ?? '');
        Resposta::sucesso(['valido' => Usuario::buscarPorTokenValido($token) !== null]);
    }

    private function redefinirSenha(): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['token' => 'obrigatorio|texto:64:64', 'senha' => 'obrigatorio|senha', 'confirmar_senha' => 'obrigatorio']);
        Validador::exigirIguais($dados, 'senha', 'confirmar_senha');
        if (!Usuario::redefinirSenha($dados['token'], $dados['senha'])) {
            Resposta::erro(400, 'Link inválido ou expirado. Peça um novo.');
        }
        Log::registrar('senha redefinida');
        Resposta::sucesso(['mensagem' => 'Senha alterada. Agora é só entrar.']);
    }
}

(new AuthController())->executar(Requisicao::comando());
