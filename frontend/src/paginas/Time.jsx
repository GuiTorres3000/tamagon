import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import Barra from '../componentes/Barra.jsx';
import Criatura from '../componentes/Criatura.jsx';
import { PAPEIS } from './constantes.js';
import Icone, { IconeDoItem } from '../componentes/Icone.jsx';

export default function Time() {
  useTitulo('Meu time');
  const { atualizarSessao } = useSessao();
  const [criaturas, setCriaturas] = useState(null);
  const [estoque, setEstoque] = useState([]);
  const [especies, setEspecies] = useState([]);
  const [tamanhoDoTime, setTamanhoDoTime] = useState(3);
  const [timeEscolhido, setTimeEscolhido] = useState([]);
  const [cuidandoDe, setCuidandoDe] = useState(null);
  const [aviso, setAviso] = useState(null);
  const [ocupado, setOcupado] = useState(false);

  const timeSalvo = (lista) => lista.filter((criatura) => criatura.no_time).sort((primeira, segunda) => primeira.ordem_time - segunda.ordem_time).map((criatura) => criatura.id_criatura);

  function aplicarCriaturas(lista) {
    setCriaturas(lista);
    setTimeEscolhido(timeSalvo(lista));
  }

  useEffect(() => {
    Promise.all([api('criatura', 'listar'), api('cuidado', 'estoque'), api('catalogo', 'especies')])
      .then(([respostaCriaturas, respostaEstoque, respostaEspecies]) => {
        aplicarCriaturas(respostaCriaturas.criaturas);
        setTamanhoDoTime(respostaCriaturas.tamanho_do_time);
        setEstoque(respostaEstoque.estoque);
        setEspecies(respostaEspecies.especies);
      })
      .catch((erro) => setAviso({ tipo: 'erro', texto: erro.message }));
  }, []);

  async function executar(acao) {
    setOcupado(true);
    try {
      await acao();
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    } finally {
      setOcupado(false);
    }
  }

  const salvarTime = () => executar(async () => {
    aplicarCriaturas((await api('criatura', 'definirTime', { corpo: { ids: timeEscolhido } })).criaturas);
    setAviso({ tipo: 'ok', texto: 'Time salvo.' });
  });

  const usarItem = (criatura, item) => executar(async () => {
    const resposta = await api('cuidado', 'usarItem', { corpo: { id_criatura: criatura.id_criatura, id_item: item.id_item } });
    setCriaturas((lista) => lista.map((atual) => (atual.id_criatura === criatura.id_criatura ? resposta.criatura : atual)));
    setEstoque(resposta.estoque);
    setAviso({ tipo: 'ok', texto: criatura.apelido + ' agradece!' });
  });

  const adotar = (especie) => executar(async () => {
    if (!window.confirm(`Adotar ${especie.nome} por ${especie.preco_adocao} moedas?`)) return;
    aplicarCriaturas((await api('criatura', 'adotar', { corpo: { id_especie: especie.id_especie } })).criaturas);
    await atualizarSessao();
    setAviso({ tipo: 'ok', texto: especie.nome + ' chegou! Ela começa na reserva.' });
  });

  function alternarNoTime(idCriatura) {
    setTimeEscolhido((time) => (time.includes(idCriatura) ? time.filter((id) => id !== idCriatura) : time.length >= tamanhoDoTime ? time : [...time, idCriatura]));
  }

  function mover(idCriatura, passo) {
    setTimeEscolhido((time) => {
      const de = time.indexOf(idCriatura);
      const para = de + passo;
      if (para < 0 || para >= time.length) return time;
      const novo = [...time];
      [novo[de], novo[para]] = [novo[para], novo[de]];
      return novo;
    });
  }

  if (!criaturas) return <p className="carregando">{aviso?.texto || 'Carregando o time…'}</p>;
  const timeMudou = timeEscolhido.join() !== timeSalvo(criaturas).join();

  return (
    <>
      <div className="cabecalho-pagina">
        <div>
          <h1 className="titulo-pagina"><Icone nome="coracao" tamanho={40} /> Meu time</h1>
          <p>Escolha até {tamanhoDoTime} criaturas e a ordem delas. Fome e energia só pesam nas arenas.</p>
        </div>
        <button className="botao" type="button" disabled={!timeMudou || !timeEscolhido.length || ocupado} onClick={salvarTime}>Salvar time</button>
      </div>
      {aviso && <p className={'aviso aviso-' + aviso.tipo} role={aviso.tipo === 'erro' ? 'alert' : 'status'}>{aviso.texto}</p>}

      <div className="grade-cartoes">
        {criaturas.map((criatura) => {
          const posicao = timeEscolhido.indexOf(criatura.id_criatura);
          const estaNoTime = posicao >= 0;
          return (
            <article key={criatura.id_criatura} className={'cartao' + (estaNoTime ? ' cartao-no-time' : '')}>
              <div className="cartao-topo">
                {estaNoTime && <span className="posicao-no-time" title="Posição no time">{posicao + 1}</span>}
                <Criatura modelo={criatura.forma.modelo} rotulo={criatura.forma.nome} />
              </div>
              <div className="cartao-corpo">
                <h2><Link to={'/criatura/' + criatura.id_criatura}>{criatura.apelido}</Link></h2>
                <p className="sub">{criatura.forma.nome}, {PAPEIS[criatura.especie.papel]} · nível {criatura.nivel}</p>
                {criatura.pontos > 0 && <p><Link className="selo-destaque" to={'/criatura/' + criatura.id_criatura}>{criatura.pontos} ponto(s) para evoluir</Link></p>}
                <div className="linha-barra"><span><Icone nome="maca" tamanho={16} /> Fome</span><Barra valor={criatura.fome} maximo={100} tipo="fome" rotulo="Fome" /><span>{criatura.fome}</span></div>
                <div className="linha-barra"><span><Icone nome="raio" tamanho={16} /> Energia</span><Barra valor={criatura.energia} maximo={100} tipo="energia" rotulo="Energia" /><span>{criatura.energia}</span></div>
                {criatura.xp_proximo && <div className="linha-barra"><span><Icone nome="estrela" tamanho={16} /> XP</span><Barra valor={criatura.xp} maximo={criatura.xp_proximo} tipo="xp" rotulo="Experiência" /><span>{criatura.xp}/{criatura.xp_proximo}</span></div>}
                {criatura.buff_ataque > 0 && <p className="sub">Ataque +{Math.round(criatura.buff_ataque * 100)}% na próxima arena</p>}
                <p className="atributos">Vida {criatura.atributos.vida} · Ataque {criatura.atributos.ataque} · Velocidade {criatura.atributos.velocidade}</p>

                <div className="acoes-do-cartao">
                  <label className="alternar">
                    <input type="checkbox" checked={estaNoTime} disabled={!estaNoTime && timeEscolhido.length >= tamanhoDoTime} onChange={() => alternarNoTime(criatura.id_criatura)} /> No time
                  </label>
                  {estaNoTime && <>
                    <button className="botao-mini" type="button" aria-label="Mover para a esquerda" disabled={posicao === 0} onClick={() => mover(criatura.id_criatura, -1)}>◀</button>
                    <button className="botao-mini" type="button" aria-label="Mover para a direita" disabled={posicao === timeEscolhido.length - 1} onClick={() => mover(criatura.id_criatura, 1)}>▶</button>
                  </>}
                  <Link className="botao-mini" to={'/criatura/' + criatura.id_criatura + '#conversa'}><Icone nome="balao" tamanho={16} /> Conversar</Link>
                  <button className="botao-mini" type="button" aria-expanded={cuidandoDe === criatura.id_criatura} onClick={() => setCuidandoDe(cuidandoDe === criatura.id_criatura ? null : criatura.id_criatura)}>Cuidar</button>
                </div>
                {cuidandoDe === criatura.id_criatura && (
                  <div className="menu-de-itens">
                    {estoque.length === 0 && <p>Sem itens. <Link to="/loja">Comprar na loja</Link></p>}
                    {estoque.map((item) => (
                      <button key={item.id_item} className="botao-item" type="button" disabled={ocupado} onClick={() => usarItem(criatura, item)}>
                        <IconeDoItem item={item} /> {item.nome} <small>x{item.quantidade}</small>
                      </button>
                    ))}
                  </div>
                )}
              </div>
            </article>
          );
        })}
      </div>

      <section className="painel espaco-acima">
        <h2>Adotar outra criatura</h2>
        <p>Criaturas novas começam no nível 1, na reserva.</p>
        <div className="linha-botoes">
          {especies.map((especie) => (
            <button key={especie.id_especie} className="botao-item" type="button" disabled={ocupado} onClick={() => adotar(especie)}>
              <img src={caminhoNoSite(especie.imagem)} alt="" width="44" height="44" /> {especie.nome} <small>{especie.preco_adocao} moedas</small>
            </button>
          ))}
        </div>
      </section>
    </>
  );
}
