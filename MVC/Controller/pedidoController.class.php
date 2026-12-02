<?php
require __DIR__ . '/Base/bootstrap.php';

class PedidoController
{
    public function executar(string $comando): void
    {
        $idDoUsuario = Sessao::exigirLogin();
        match ($comando) {
            'carrinho'          => $this->responderComCarrinho($idDoUsuario),
            'adicionar'         => $this->adicionar($idDoUsuario),
            'alterarQuantidade' => $this->alterarQuantidade($idDoUsuario),
            'finalizar'         => $this->finalizar($idDoUsuario),
            default             => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    private function responderComCarrinho(int $idDoUsuario, array $extras = []): void
    {
        Resposta::sucesso($extras + [
            'carrinho' => Pedido::carrinho($idDoUsuario),
            'moedas'   => (int)Usuario::buscarPorId($idDoUsuario)['moedas'],
        ]);
    }

    private function adicionar(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_item' => 'obrigatorio|inteiro:1', 'quantidade' => 'inteiro:1:' . Pedido::QUANTIDADE_MAXIMA]);
        Pedido::adicionarItem($idDoUsuario, $dados['id_item'], $dados['quantidade'] ?? 1);
        Log::registrar("carrinho: +{$dados['id_item']}");
        $this->responderComCarrinho($idDoUsuario);
    }

    private function alterarQuantidade(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_item' => 'obrigatorio|inteiro:1', 'quantidade' => 'obrigatorio|inteiro:0:' . Pedido::QUANTIDADE_MAXIMA]);
        Pedido::alterarQuantidade($idDoUsuario, $dados['id_item'], $dados['quantidade']);
        $this->responderComCarrinho($idDoUsuario);
    }

    private function finalizar(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $compra = Pedido::finalizarCompra($idDoUsuario);
        Log::registrar("compra finalizada: pedido {$compra['id_pedido']}, {$compra['total']} moedas");
        $this->responderComCarrinho($idDoUsuario, ['compra' => $compra]);
    }
}

(new PedidoController())->executar(Requisicao::comando());
