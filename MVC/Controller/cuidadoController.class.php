<?php
require __DIR__ . '/Base/bootstrap.php';

// Parte "Tamagotchi": usar comida e descanso do estoque. Sem relógio: só ações do jogador.
class CuidadoController
{
    public function executar(string $comando): void
    {
        $idDoUsuario = Sessao::exigirLogin();
        match ($comando) {
            'estoque'  => Resposta::sucesso(['estoque' => Pedido::estoque($idDoUsuario)]),
            'usarItem' => $this->usarItem($idDoUsuario),
            default    => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    private function usarItem(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_criatura' => 'obrigatorio|inteiro:1', 'id_item' => 'obrigatorio|inteiro:1']);
        Criatura::usarItem($dados['id_criatura'], $idDoUsuario, $dados['id_item']);
        Log::registrar("usou o item {$dados['id_item']} na criatura {$dados['id_criatura']}");
        Resposta::sucesso([
            'criatura' => Criatura::detalharParaCliente($dados['id_criatura'], $idDoUsuario),
            'estoque'  => Pedido::estoque($idDoUsuario),
        ]);
    }
}

(new CuidadoController())->executar(Requisicao::comando());
