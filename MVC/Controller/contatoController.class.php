<?php
require __DIR__ . '/Base/bootstrap.php';

class ContatoController
{
    const ASSUNTOS = ['duvida' => 'Dúvida', 'sugestao' => 'Sugestão', 'problema' => 'Problema', 'outro' => 'Outro'];

    public function executar(string $comando): void
    {
        $comando === 'enviar' ? $this->enviar() : Resposta::erro(404, 'Comando inexistente.');
    }

    private function enviar(): void
    {
        Sessao::exigirEscrita();
        $dadosRecebidos = Requisicao::dados();
        // Campo escondido que só robôs preenchem
        if (!empty($dadosRecebidos['site'])) {
            Log::registrar('contato: robô barrado');
            Resposta::sucesso(['mensagem' => 'Mensagem enviada. Obrigado!']);
        }
        if (!Sessao::dentroDoLimite('contato', 3, 3600)) {
            Resposta::erro(429, 'Você já enviou várias mensagens. Tente novamente mais tarde.');
        }
        $dados = Validador::validar($dadosRecebidos, [
            'nome' => 'obrigatorio|texto:2:60', 'email' => 'obrigatorio|email',
            'assunto' => 'obrigatorio|opcoes:' . implode(',', array_keys(self::ASSUNTOS)), 'mensagem' => 'obrigatorio|texto:10:2000',
        ]);
        $assunto = self::ASSUNTOS[$dados['assunto']];
        $enviado = Email::enviar(
            (string)Config::valor('email.destinatario_contato'),
            "[Tamagon] $assunto de {$dados['nome']}",
            "Nome: {$dados['nome']}\nE-mail: {$dados['email']}\nAssunto: $assunto\n\n{$dados['mensagem']}\n",
            $dados['email']
        );
        Log::registrar('contato: ' . ($enviado ? 'enviado' : 'falhou'));
        $enviado ? Resposta::sucesso(['mensagem' => 'Mensagem enviada. Obrigado pelo contato!']) : Resposta::erro(502, 'Não foi possível enviar agora. Tente de novo em instantes.');
    }
}

(new ContatoController())->executar(Requisicao::comando());
