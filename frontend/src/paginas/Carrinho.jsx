import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import Icone, { IconeDoItem } from '../componentes/Icone.jsx';

// Carrinho: pedidos x itens (n..n). Preço sempre o do catálogo; quem calcula o total é o servidor.
export default function Carrinho() {
  useTitulo('Carrinho');
  const { atualizarSessao } = useSessao();
  const [carrinho, setCarrinho] = useState(null);
  const [moedas, setMoedas] = useState(0);
  const [aviso, setAviso] = useState(null);
  const [comprando, setComprando] = useState(false);

  function aplicar(resposta) {
    setCarrinho(resposta.carrinho);
    setMoedas(resposta.moedas);
  }

  useEffect(() => { api('pedido', 'carrinho').then(aplicar).catch((erro) => setAviso({ tipo: 'erro', texto: erro.message })); }, []);

  async function alterarQuantidade(idItem, quantidade) {
    try {
      aplicar(await api('pedido', 'alterarQuantidade', { corpo: { id_item: idItem, quantidade } }));
      atualizarSessao();
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    }
  }

  async function finalizar() {
    setComprando(true);
    try {
      const resposta = await api('pedido', 'finalizar', { corpo: {} });
      aplicar(resposta);
      atualizarSessao();
      setAviso({ tipo: 'ok', texto: `Compra concluída: ${resposta.compra.total} moedas. Os itens já estão no seu estoque.` });
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    } finally {
      setComprando(false);
    }
  }

  if (!carrinho) return <p className="carregando">{aviso?.texto || 'Carregando…'}</p>;

  return (
    <>
      <div className="cabecalho-pagina">
        <h1 className="titulo-pagina"><Icone nome="cesta" tamanho={40} /> Carrinho</h1>
        <span>Saldo: <span className="chip-moedas">{moedas} moedas</span></span>
      </div>
      {aviso && <p className={'aviso aviso-' + aviso.tipo} role="status">{aviso.texto}</p>}
      <div className="painel">
        {carrinho.itens.length === 0 ? (
          <>
            <p>Seu carrinho está vazio.</p>
            <Link className="botao" to="/loja">Ir à loja</Link>
          </>
        ) : (
          <>
            <div className="tabela-rolavel">
              <table>
                <thead><tr><th>Item</th><th className="numero">Preço</th><th>Quantidade</th><th className="numero">Subtotal</th><th></th></tr></thead>
                <tbody>
                  {carrinho.itens.map((item) => (
                    <tr key={item.id_item}>
                      <td><IconeDoItem item={item} /> <Link to={'/detalhe/item/' + item.id_item}>{item.nome}</Link></td>
                      <td className="numero">{item.preco}</td>
                      <td>
                        <input className="campo-quantidade" type="number" min="1" max="99" defaultValue={item.quantidade} aria-label={'Quantidade de ' + item.nome}
                               onBlur={(evento) => {
                                 const quantidade = parseInt(evento.target.value, 10);
                                 if (quantidade >= 1 && quantidade <= 99 && quantidade !== Number(item.quantidade)) alterarQuantidade(item.id_item, quantidade);
                                 else evento.target.value = item.quantidade;
                               }} />
                      </td>
                      <td className="numero">{item.subtotal}</td>
                      <td className="numero"><button className="botao-secundario" type="button" onClick={() => alterarQuantidade(item.id_item, 0)}>Remover</button></td>
                    </tr>
                  ))}
                </tbody>
                <tfoot><tr><th colSpan={3} className="numero">Total</th><th className="numero">{carrinho.total} moedas</th><th></th></tr></tfoot>
              </table>
            </div>
            <div className="linha-botoes separar">
              <Link className="botao-secundario" to="/loja">Continuar comprando</Link>
              <button className="botao" type="button" onClick={finalizar} disabled={comprando}>Finalizar compra</button>
            </div>
          </>
        )}
      </div>
      <p className="sub espaco-acima">Os itens comprados vão para o estoque. Use-os em <Link to="/time">Meu time</Link>.</p>
    </>
  );
}
