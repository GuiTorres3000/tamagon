import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import { TIPOS_DE_ITEM } from './constantes.js';
import Icone, { IconeDoItem } from '../componentes/Icone.jsx';

// Listagem pública 2: itens, com busca e filtro. "Comprar" coloca no carrinho e leva até ele.
export default function Loja() {
  useTitulo('Loja');
  const { usuario, atualizarSessao } = useSessao();
  const navegar = useNavigate();
  const [itens, setItens] = useState(null);
  const [busca, setBusca] = useState('');
  const [tipo, setTipo] = useState('');
  const [erro, setErro] = useState('');

  useEffect(() => { api('catalogo', 'itens').then((resposta) => setItens(resposta.itens)).catch(() => setItens([])); }, []);

  async function comprar(item) {
    if (!usuario) {
      navegar('/entrar?voltar=/loja');
      return;
    }
    try {
      await api('pedido', 'adicionar', { corpo: { id_item: item.id_item, quantidade: 1 } });
      await atualizarSessao();
      navegar('/carrinho');
    } catch (falha) {
      setErro(falha.message);
    }
  }

  const termo = busca.trim().toLowerCase();
  const visiveis = (itens || []).filter((item) => (!tipo || item.tipo === tipo) && (!termo || (item.nome + ' ' + item.descricao).toLowerCase().includes(termo)));

  return (
    <>
      <div className="cabecalho-pagina">
        <div>
          <h1 className="titulo-pagina"><Icone nome="loja" tamanho={40} /> Loja</h1>
          <p>Criaturas bem cuidadas lutam melhor nas arenas.</p>
        </div>
        <div className="filtros">
          <div className="campo campo-em-linha"><label htmlFor="busca">Buscar</label><input id="busca" value={busca} maxLength={40} onChange={(evento) => setBusca(evento.target.value)} /></div>
          <div className="campo campo-em-linha">
            <label htmlFor="filtro-tipo">Tipo</label>
            <select id="filtro-tipo" value={tipo} onChange={(evento) => setTipo(evento.target.value)}>
              <option value="">Todos</option>
              {Object.entries(TIPOS_DE_ITEM).map(([valor, rotulo]) => <option key={valor} value={valor}>{rotulo}</option>)}
            </select>
          </div>
        </div>
      </div>
      {erro && <p className="aviso aviso-erro" role="alert">{erro}</p>}
      {itens === null && <p className="carregando">Carregando…</p>}
      {itens && visiveis.length === 0 && <p className="painel">Nenhum item encontrado.</p>}
      <div className="grade-cartoes">
        {visiveis.map((item) => (
          <article key={item.id_item} className="cartao">
            <div className="cartao-corpo">
              <div className="titulo-com-icone">
                <span className="icone-item"><IconeDoItem item={item} tamanho={48} /></span>
                <div><h2><Link to={'/detalhe/item/' + item.id_item}>{item.nome}</Link></h2><span className="selo">{TIPOS_DE_ITEM[item.tipo]}</span></div>
              </div>
              <p>{item.descricao}</p>
              <ul className="efeitos">
                {Number(item.efeito_fome) > 0 && <li>Fome +{item.efeito_fome}</li>}
                {Number(item.efeito_energia) > 0 && <li>Energia +{item.efeito_energia}</li>}
                {Number(item.buff_ataque) > 0 && <li>Ataque +{Math.round(item.buff_ataque * 100)}% na próxima arena</li>}
              </ul>
              <div className="rodape-cartao">
                <span className="chip-moedas">{item.preco} moedas</span>
                <button className="botao" type="button" onClick={() => comprar(item)}>Comprar</button>
              </div>
            </div>
          </article>
        ))}
      </div>
    </>
  );
}
