import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import { PAPEIS, TIPOS_DE_ITEM, imagemDaEvolucao } from './constantes.js';
import NaoEncontrada from './NaoEncontrada.jsx';
import { IconeDoItem } from '../componentes/Icone.jsx';

const EFEITOS = { dano: 'Dano', cura: 'Cura', escudo: 'Escudo', provocar: 'Provocar', veneno: 'Tontura' };
const ALVOS = { inimigo: 'um inimigo', todos_inimigos: 'todos os inimigos', aliado: 'um aliado', todos_aliados: 'todos os aliados', si: 'si mesma' };

// Detalhe de 1 registro de qualquer tipo, com um único endpoint: catalogo?command=detalhe&tipo=...&id=...
export default function Detalhe() {
  const { tipo, id } = useParams();
  const [dados, setDados] = useState(null);
  const [naoAchou, setNaoAchou] = useState(false);
  useTitulo(dados?.registro?.nome);

  useEffect(() => {
    setDados(null);
    setNaoAchou(false);
    api('catalogo', 'detalhe', { parametros: { tipo, id } }).then(setDados).catch(() => setNaoAchou(true));
  }, [tipo, id]);

  if (naoAchou) return <NaoEncontrada />;
  if (!dados) return <p className="carregando">Carregando…</p>;
  if (dados.tipo === 'especie') return <DetalheDaEspecie {...dados} />;
  if (dados.tipo === 'item') return <DetalheDoItem item={dados.registro} />;
  return <DetalheDaHabilidade habilidade={dados.registro} especie={dados.especie} />;
}

function DetalheDaEspecie({ registro: especie, habilidades, parceira }) {
  const ramos = { 0: 'Assinatura', 1: 'Ramo 1: ' + especie.forma1_nome, 2: 'Ramo 2: ' + especie.forma2_nome };
  return (
    <>
      <p className="trilha"><Link to="/criaturas">Criaturas</Link> / {especie.nome}</p>
      <div className="detalhe">
        <div className="tela-lcd retrato"><img src={caminhoNoSite(especie.imagem)} alt={especie.nome} width="220" height="220" /></div>
        <div>
          <h1>{especie.nome}</h1>
          <p><span className="selo">{PAPEIS[especie.papel]}</span></p>
          <p className="texto-grande">{especie.descricao}</p>
          <p className="atributos">Vida {especie.vida_base} · Ataque {especie.ataque_base} · Velocidade {especie.velocidade_base}</p>
          <div className="painel">
            <h2>Combo: {especie.combo_nome}</h2>
            <p>{especie.combo_descricao}</p>
            {parceira && <p>Parceira: <Link to={'/detalhe/especie/' + parceira.id_especie}>{parceira.nome}</Link></p>}
            <p>Adoção extra: {especie.preco_adocao} moedas</p>
          </div>
        </div>
      </div>
      <h2 className="espaco-acima">Evoluções</h2>
      <div className="grade-duas">
        {[1, 2].map((ramo) => (
          <div key={ramo} className="painel centralizado">
            <img src={caminhoNoSite(imagemDaEvolucao(especie, ramo))} alt={especie['forma' + ramo + '_nome']} width="160" height="160" />
            <h3>{especie['forma' + ramo + '_nome']}</h3>
            <p>Liberando a primeira habilidade do ramo {ramo}</p>
          </div>
        ))}
      </div>
      <h2 className="espaco-acima">Árvore de habilidades</h2>
      <div className="arvore">
        {[0, 1, 2].map((ramo) => (
          <div key={ramo} className="ramo">
            <h3>{ramos[ramo]}</h3>
            {habilidades.filter((habilidade) => Number(habilidade.ramo) === ramo).map((habilidade) => (
              <Link key={habilidade.id_habilidade} className="no" to={'/detalhe/habilidade/' + habilidade.id_habilidade}>
                <strong>{habilidade.nome}</strong><span>{habilidade.descricao}</span>
              </Link>
            ))}
          </div>
        ))}
      </div>
    </>
  );
}

function DetalheDoItem({ item }) {
  const { usuario, atualizarSessao } = useSessao();
  const navegar = useNavigate();
  async function comprar() {
    if (!usuario) return navegar('/entrar?voltar=/detalhe/item/' + item.id_item);
    await api('pedido', 'adicionar', { corpo: { id_item: item.id_item, quantidade: 1 } });
    await atualizarSessao();
    navegar('/carrinho');
  }
  return (
    <div className="painel estreito">
      <p className="trilha"><Link to="/loja">Loja</Link> / {item.nome}</p>
      <div className="titulo-com-icone">
        <span className="icone-item icone-grande"><IconeDoItem item={item} tamanho={72} /></span>
        <div><h1>{item.nome}</h1><span className="selo">{TIPOS_DE_ITEM[item.tipo]}</span></div>
      </div>
      <p className="texto-grande">{item.descricao}</p>
      <dl className="lista-de-dados">
        <dt>Recupera fome</dt><dd>+{item.efeito_fome}</dd>
        <dt>Recupera energia</dt><dd>+{item.efeito_energia}</dd>
        <dt>Bônus de ataque</dt><dd>{Number(item.buff_ataque) > 0 ? '+' + Math.round(item.buff_ataque * 100) + '% na próxima arena' : 'Nenhum'}</dd>
        <dt>Preço</dt><dd><span className="chip-moedas">{item.preco} moedas</span></dd>
      </dl>
      <button className="botao" type="button" onClick={comprar}>Comprar</button>
    </div>
  );
}

function DetalheDaHabilidade({ habilidade, especie }) {
  const ramo = Number(habilidade.ramo);
  return (
    <div className="painel estreito">
      <p className="trilha"><Link to="/criaturas">Criaturas</Link> / <Link to={'/detalhe/especie/' + especie.id_especie}>{especie.nome}</Link> / {habilidade.nome}</p>
      <h1>{habilidade.nome}</h1>
      <p className="texto-grande">{habilidade.descricao}</p>
      <dl className="lista-de-dados">
        <dt>Posição na árvore</dt><dd>{ramo === 0 ? 'Assinatura' : 'Ramo ' + ramo + ' (' + especie['forma' + ramo + '_nome'] + '), nível ' + habilidade.tier}</dd>
        <dt>Custo</dt><dd>{habilidade.custo_pontos} ponto(s)</dd>
        {habilidade.efeito && <><dt>Efeito</dt><dd>{EFEITOS[habilidade.efeito]} em {ALVOS[habilidade.alvo]}</dd></>}
        {habilidade.tipo === 'ativa' && <><dt>Potência</dt><dd>{habilidade.valor}x o ataque</dd><dt>Recarga</dt><dd>{habilidade.recarga} turno(s)</dd></>}
        {habilidade.stat && <><dt>Atributo</dt><dd>{habilidade.stat} +{Math.round(habilidade.valor * 100)}%</dd></>}
        {habilidade.tipo === 'combo' && <><dt>Bônus no combo</dt><dd>+{habilidade.valor} no multiplicador</dd></>}
      </dl>
    </div>
  );
}
