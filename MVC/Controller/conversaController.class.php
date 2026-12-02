<?php
require __DIR__ . '/Base/bootstrap.php';

// Chat com a criatura (recurso com LLM). Cada criatura tem a personalidade da espécie,
// reage à fome e ao cansaço e lembra da conversa, que fica salva na tabela mensagens.
// Para a LLM vão só a conversa e os dados da criatura. Nunca nome real, e-mail ou dados de conta.
class ConversaController
{
    const MENSAGENS_NA_TELA = 60;
    const MENSAGENS_DE_MEMORIA = 30; // quantas das últimas mensagens a IA recebe a cada resposta

    public function executar(string $comando): void
    {
        $idDoUsuario = Sessao::exigirLogin();
        match ($comando) {
            'historico' => $this->historico($idDoUsuario),
            'falar'     => $this->falar($idDoUsuario),
            'esquecer'  => $this->esquecer($idDoUsuario),
            default     => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    private function historico(int $idDoUsuario): void
    {
        $idCriatura = $this->criaturaDoUsuario(Requisicao::parametroInteiro('id_criatura'), $idDoUsuario);
        Resposta::sucesso(['mensagens' => Mensagem::ultimas($idCriatura, self::MENSAGENS_NA_TELA)]);
    }

    private function falar(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_criatura' => 'obrigatorio|inteiro:1', 'texto' => 'obrigatorio|texto:1:300']);
        $idCriatura = $this->criaturaDoUsuario($dados['id_criatura'], $idDoUsuario);
        if (!Sessao::dentroDoLimite('conversa', (int)Config::valor('llm.limite_por_hora', 60), 3600)) {
            Resposta::erro(429, 'Sua criatura precisa de um descanso da conversa. Volte daqui a pouco.');
        }

        $criatura = Criatura::detalharParaCliente($idCriatura, $idDoUsuario);
        $mensagemDoDono = Mensagem::adicionar($idCriatura, 'dono', $dados['texto']);
        $memoria = Mensagem::ultimas($idCriatura, self::MENSAGENS_DE_MEMORIA);

        $resposta = Llm::conversar(
            Personalidade::instrucoes($criatura, $this->diasJuntos($idCriatura, $idDoUsuario), Mensagem::quantidade($idCriatura)),
            $this->paraALlm($memoria)
        );
        $fonte = $resposta ? 'gemini' : 'local';
        if (!$resposta) {
            $nomeDoDono = Personalidade::nomeDoDonoNaConversa($memoria) ?? explode(' ', Usuario::buscarPorId($idDoUsuario)['nome'])[0];
            $resposta = Personalidade::respostaLocal($criatura, $dados['texto'], $nomeDoDono);
        }
        $resposta = trim(preg_replace('/\s+/u', ' ', $resposta));
        $mensagemDaCriatura = Mensagem::adicionar($idCriatura, 'criatura', $resposta, $fonte);

        Log::registrar("conversa com a criatura $idCriatura (resposta: $fonte)"); // o conteúdo da conversa não vai para o log
        Resposta::sucesso(['mensagens' => [$mensagemDoDono, $mensagemDaCriatura]]);
    }

    private function esquecer(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_criatura' => 'obrigatorio|inteiro:1']);
        $idCriatura = $this->criaturaDoUsuario($dados['id_criatura'], $idDoUsuario);
        Mensagem::apagarDaCriatura($idCriatura);
        Log::registrar("conversa com a criatura $idCriatura apagada");
        Resposta::sucesso(['mensagens' => []]);
    }

    // Só o dono conversa com a própria criatura
    private function criaturaDoUsuario(int $idCriatura, int $idDoUsuario): int
    {
        if ($idCriatura < 1 || !Criatura::buscarDoUsuario($idCriatura, $idDoUsuario)) {
            Resposta::erro(404, 'Criatura não encontrada.');
        }
        return $idCriatura;
    }

    private function diasJuntos(int $idCriatura, int $idDoUsuario): int
    {
        $criadaEm = strtotime(Criatura::buscarDoUsuario($idCriatura, $idDoUsuario)['criado_em']);
        return max(1, (int)floor((time() - $criadaEm) / 86400) + 1);
    }

    // Formato do Gemini: dono = "user", criatura = "model". A conversa precisa começar pelo usuário.
    private function paraALlm(array $mensagens): array
    {
        while ($mensagens && $mensagens[0]['autor'] !== 'dono') {
            array_shift($mensagens);
        }
        return array_map(fn($mensagem) => ['papel' => $mensagem['autor'] === 'dono' ? 'user' : 'model', 'texto' => $mensagem['texto']], $mensagens);
    }
}

(new ConversaController())->executar(Requisicao::comando());
