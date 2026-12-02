<?php
// Carrinho e compras (pedidos x itens). O estoque do jogador = itens de pedidos pagos menos os já usados.
class Pedido
{
    const QUANTIDADE_MAXIMA = 99;

    private static function idDoCarrinho(int $idUsuario, bool $criarSeNaoExistir): ?int
    {
        $carrinho = Conexao::buscarUm("SELECT id_pedido FROM pedidos WHERE id_usuario = ? AND status = 'aberto' ORDER BY id_pedido DESC LIMIT 1", [$idUsuario]);
        if ($carrinho) {
            return (int)$carrinho['id_pedido'];
        }
        if (!$criarSeNaoExistir) {
            return null;
        }
        Conexao::executar("INSERT INTO pedidos (id_usuario, status) VALUES (?, 'aberto')", [$idUsuario]);
        return Conexao::ultimoId();
    }

    private static function recalcularTotal(int $idPedido): void
    {
        Conexao::executar('UPDATE pedidos SET total = (SELECT COALESCE(SUM(quantidade * preco_unit), 0) FROM pedido_itens WHERE id_pedido = ?) WHERE id_pedido = ?', [$idPedido, $idPedido]);
    }

    // Itens do carrinho, sempre com o preço atual do catálogo
    public static function carrinho(int $idUsuario): array
    {
        $idPedido = self::idDoCarrinho($idUsuario, false);
        if ($idPedido === null) {
            return ['itens' => [], 'total' => 0];
        }
        $itens = Conexao::buscarTodos(
            'SELECT i.id_item, i.nome, i.icone, i.preco, pi.quantidade, pi.quantidade * i.preco AS subtotal
             FROM pedido_itens pi JOIN itens i USING (id_item) WHERE pi.id_pedido = ? ORDER BY i.id_item',
            [$idPedido]
        );
        return ['itens' => $itens, 'total' => array_sum(array_column($itens, 'subtotal'))];
    }

    public static function quantidadeNoCarrinho(int $idUsuario): int
    {
        return (int)Conexao::executar(
            "SELECT COALESCE(SUM(pi.quantidade), 0) FROM pedido_itens pi JOIN pedidos p USING (id_pedido) WHERE p.id_usuario = ? AND p.status = 'aberto'",
            [$idUsuario]
        )->fetchColumn();
    }

    public static function adicionarItem(int $idUsuario, int $idItem, int $quantidade): void
    {
        $item = Item::buscarPorId($idItem);
        if (!$item) {
            throw ValidacaoException::com('Item inexistente.');
        }
        Conexao::emTransacao(function () use ($idUsuario, $item, $quantidade) {
            $idPedido = self::idDoCarrinho($idUsuario, true);
            Conexao::executar(
                'INSERT INTO pedido_itens (id_pedido, id_item, quantidade, preco_unit) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantidade = LEAST(?, quantidade + VALUES(quantidade)), preco_unit = VALUES(preco_unit)',
                [$idPedido, $item['id_item'], $quantidade, $item['preco'], self::QUANTIDADE_MAXIMA]
            );
            self::recalcularTotal($idPedido);
        });
    }

    // Quantidade 0 remove o item do carrinho
    public static function alterarQuantidade(int $idUsuario, int $idItem, int $quantidade): void
    {
        $idPedido = self::idDoCarrinho($idUsuario, false);
        if ($idPedido === null) {
            return;
        }
        if ($quantidade <= 0) {
            Conexao::executar('DELETE FROM pedido_itens WHERE id_pedido = ? AND id_item = ?', [$idPedido, $idItem]);
        } else {
            Conexao::executar('UPDATE pedido_itens SET quantidade = ? WHERE id_pedido = ? AND id_item = ?', [min($quantidade, self::QUANTIDADE_MAXIMA), $idPedido, $idItem]);
        }
        self::recalcularTotal($idPedido);
    }

    // Paga com moedas. A linha do usuário fica travada (FOR UPDATE) para não gastar duas vezes.
    public static function finalizarCompra(int $idUsuario): array
    {
        return Conexao::emTransacao(function () use ($idUsuario) {
            $moedas = (int)Conexao::executar('SELECT moedas FROM usuarios WHERE id_usuario = ? FOR UPDATE', [$idUsuario])->fetchColumn();
            $idPedido = self::idDoCarrinho($idUsuario, false);
            $quantidadeDeItens = $idPedido ? (int)Conexao::executar('SELECT COUNT(*) FROM pedido_itens WHERE id_pedido = ?', [$idPedido])->fetchColumn() : 0;
            if ($quantidadeDeItens === 0) {
                throw ValidacaoException::com('Seu carrinho está vazio.');
            }

            // O preço sempre vem do catálogo, nunca do navegador
            Conexao::executar('UPDATE pedido_itens pi JOIN itens i USING (id_item) SET pi.preco_unit = i.preco WHERE pi.id_pedido = ?', [$idPedido]);
            self::recalcularTotal($idPedido);
            $total = (int)Conexao::executar('SELECT total FROM pedidos WHERE id_pedido = ?', [$idPedido])->fetchColumn();
            if ($moedas < $total) {
                throw ValidacaoException::com('Moedas insuficientes: faltam ' . ($total - $moedas) . '.');
            }

            Usuario::adicionarMoedas($idUsuario, -$total);
            Conexao::executar("UPDATE pedidos SET status = 'pago', pago_em = NOW() WHERE id_pedido = ?", [$idPedido]);
            return ['id_pedido' => $idPedido, 'total' => $total, 'moedas' => $moedas - $total];
        });
    }

    public static function estoque(int $idUsuario): array
    {
        return Conexao::buscarTodos(
            "SELECT i.id_item, i.nome, i.icone, i.tipo, SUM(pi.quantidade - pi.usada) AS quantidade
             FROM pedido_itens pi
             JOIN pedidos p ON p.id_pedido = pi.id_pedido AND p.status = 'pago'
             JOIN itens i ON i.id_item = pi.id_item
             WHERE p.id_usuario = ?
             GROUP BY i.id_item, i.nome, i.icone, i.tipo
             HAVING quantidade > 0
             ORDER BY i.id_item",
            [$idUsuario]
        );
    }

    // Gasta 1 unidade do estoque. Use dentro de uma transação.
    public static function consumirDoEstoque(int $idUsuario, int $idItem): bool
    {
        $linha = Conexao::buscarUm(
            "SELECT pi.id_pedido FROM pedido_itens pi JOIN pedidos p USING (id_pedido)
             WHERE p.id_usuario = ? AND p.status = 'pago' AND pi.id_item = ? AND pi.quantidade > pi.usada
             ORDER BY p.id_pedido LIMIT 1 FOR UPDATE",
            [$idUsuario, $idItem]
        );
        if (!$linha) {
            return false;
        }
        Conexao::executar('UPDATE pedido_itens SET usada = usada + 1 WHERE id_pedido = ? AND id_item = ?', [$linha['id_pedido'], $idItem]);
        return true;
    }

    // Kit inicial: um pedido já pago, de valor zero
    public static function darPresente(int $idUsuario, array $quantidadePorNomeDoItem): void
    {
        Conexao::executar("INSERT INTO pedidos (id_usuario, status, total, pago_em) VALUES (?, 'pago', 0, NOW())", [$idUsuario]);
        $idPedido = Conexao::ultimoId();
        foreach ($quantidadePorNomeDoItem as $nomeDoItem => $quantidade) {
            $item = Conexao::buscarUm('SELECT id_item FROM itens WHERE nome = ?', [$nomeDoItem]);
            if ($item) {
                Conexao::executar('INSERT INTO pedido_itens (id_pedido, id_item, quantidade, preco_unit) VALUES (?, ?, ?, 0)', [$idPedido, $item['id_item'], $quantidade]);
            }
        }
    }
}
