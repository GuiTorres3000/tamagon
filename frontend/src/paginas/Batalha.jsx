import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import Barra from '../componentes/Barra.jsx';
import Criatura from '../componentes/Criatura.jsx';

const PAUSA_ENTRE_ACOES = 700;
const esperar = (milissegundos) => new Promise((resolver) => setTimeout(resolver, milissegundos));
const reduzirMovimento = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

function ordensIniciais(batalha) {
  const ordens = {};
  (batalha?.unidades || []).filter((unidade) => unidade.lado === 'a' && unidade.vida > 0).forEach((unidade) => { ordens[unidade.id] = { acao: 'basico', alvo: '' }; });
  return ordens;
}

function primeiraViva(batalha, lado) {
  return (batalha?.unidades || []).filter((unidade) => unidade.lado === lado && unidade.vida > 0).sort((primeira, segunda) => primeira.posicao - segunda.posicao)[0]?.id || null;
}

// Prévia do alvo com a mesma regra do servidor: provocação força o alvo; sem escolha, vale a primeira da fila.
function alvosPrevistos(unidade, ordem, unidades) {
  const habilidade = unidade.habilidades.find((possivel) => String(possivel.id) === String(ordem?.acao));
  const tipo = habilidade ? habilidade.alvo : 'inimigo';
  const vivas = (lado) => unidades.filter((outra) => outra.lado === lado && outra.vida > 0).sort((primeira, segunda) => primeira.posicao - segunda.posicao);
  if (tipo === 'todos_inimigos') return { tipo, ids: vivas('b').map((outra) => outra.id) };
  if (tipo === 'todos_aliados') return { tipo, ids: vivas('a').map((outra) => outra.id) };
  if (tipo === 'si') return { tipo, ids: [unidade.id] };
  const candidatas = vivas(tipo === 'inimigo' ? 'b' : 'a');
  const provocadora = tipo === 'inimigo' && candidatas.find((outra) => outra.provocando > 0);
  if (provocadora) return { tipo, ids: [provocadora.id], forcado: true };
  const escolhida = candidatas.find((outra) => outra.id === ordem?.alvo);
  return { tipo, ids: escolhida ? [escolhida.id] : candidatas.slice(0, 1).map((outra) => outra.id), automatico: !escolhida };
}

function descreverResultado(resultado, nomes) {
  const nome = nomes[resultado.alvo];
  const desmaiou = resultado.desmaiou ? ' (desmaiou)' : '';
  return {
    dano: `${nome} ${resultado.variacao}${desmaiou}`,
    veneno_tick: `${nome} ${resultado.variacao} de tontura${desmaiou}`,
    cura: `${nome} +${resultado.variacao} de vida`,
    escudo: `${nome} ganhou escudo ${resultado.variacao}`,
    provocar: `${nome} provoca e ganha escudo ${resultado.variacao}`,
    veneno: `${nome} ficou tonto`,
  }[resultado.efeito] || nome;
}

export default function Batalha() {
  useTitulo('Batalha');
  const { atualizarSessao } = useSessao();
  const local = useLocation();
  const navegar = useNavigate();
  const [batalha, setBatalha] = useState(local.state?.batalha || null);
  const [vidaDuranteAnimacao, setVidaDuranteAnimacao] = useState({});
  const [ordens, setOrdens] = useState(() => ordensIniciais(local.state?.batalha));
  const [selecionada, setSelecionada] = useState(() => primeiraViva(local.state?.batalha, 'a'));
  const [registro, setRegistro] = useState([]);
  const [quemAge, setQuemAge] = useState(null);
  const [setaDaAcao, setSetaDaAcao] = useState(null);
  const [numerosFlutuantes, setNumerosFlutuantes] = useState({});
  const [animacoes, setAnimacoes] = useState({});
  const [animando, setAnimando] = useState(false);
  const [aviso, setAviso] = useState(null);
  const palcoRef = useRef(null);
  const cartoesRef = useRef({});
  const [posicoes, setPosicoes] = useState({ largura: 0, altura: 0, cartoes: {} });

  useEffect(() => {
    if (batalha) return;
    api('batalha', 'atual').then((resposta) => {
      if (!resposta.batalha) return navegar('/arenas', { replace: true });
      setBatalha(resposta.batalha);
      setOrdens(ordensIniciais(resposta.batalha));
      setSelecionada(primeiraViva(resposta.batalha, 'a'));
    }).catch((erro) => setAviso({ tipo: 'erro', texto: erro.message }));
  }, [batalha, navegar]);

  const nomes = useMemo(() => Object.fromEntries((batalha?.unidades || []).map((unidade) => [unidade.id, unidade.nome + (unidade.lado === 'b' ? ' (rival)' : '')])), [batalha]);

  // Posição de cada cartão dentro do palco, para desenhar as setas por cima
  const medir = useCallback(() => {
    if (!palcoRef.current) return;
    const palco = palcoRef.current.getBoundingClientRect();
    const cartoes = {};
    Object.entries(cartoesRef.current).forEach(([id, elemento]) => {
      if (!elemento) return;
      const caixa = elemento.getBoundingClientRect();
      cartoes[id] = { x: caixa.left - palco.left, y: caixa.top - palco.top, largura: caixa.width, altura: caixa.height };
    });
    setPosicoes({ largura: palco.width, altura: palco.height, cartoes });
  }, []);
  useLayoutEffect(medir, [medir, batalha, selecionada, ordens, animando]);
  useEffect(() => {
    if (!palcoRef.current) return undefined;
    const observador = new ResizeObserver(medir);
    observador.observe(palcoRef.current);
    return () => observador.disconnect();
  }, [medir, batalha]);

  if (!batalha) return <p className="carregando">{aviso?.texto || 'Preparando a arena…'}</p>;

  const unidades = batalha.unidades.map((unidade) => ({ ...unidade, ...(vidaDuranteAnimacao[unidade.id] || {}) }));
  const minhas = unidades.filter((unidade) => unidade.lado === 'a');
  const rivais = unidades.filter((unidade) => unidade.lado === 'b');
  const terminou = batalha.vencedor !== null && !animando;
  const unidadeSelecionada = minhas.find((unidade) => unidade.id === selecionada && unidade.vida > 0) || null;
  const previsao = unidadeSelecionada ? alvosPrevistos(unidadeSelecionada, ordens[unidadeSelecionada.id], unidades) : null;

  function mudarOrdem(idUnidade, campo, valor) {
    setOrdens((atuais) => ({ ...atuais, [idUnidade]: { ...atuais[idUnidade], [campo]: valor, ...(campo === 'acao' ? { alvo: '' } : {}) } }));
  }

  // Clique: cartão meu = seleciona e mostra a seta; cartão rival = vira o alvo da selecionada
  function clicarNoCartao(unidade) {
    if (animando || terminou || unidade.vida <= 0) return;
    if (unidade.lado === 'a') setSelecionada(unidade.id);
    else if (unidadeSelecionada && previsao?.tipo === 'inimigo') mudarOrdem(unidadeSelecionada.id, 'alvo', unidade.id);
  }

  function animar(ids, tipo, chave) {
    setAnimacoes((atuais) => ({ ...atuais, ...Object.fromEntries(ids.map((id) => [id, { tipo, chave: chave + id }])) }));
  }

  async function executarTurno() {
    setAviso(null);
    setAnimando(true);
    let novaBatalha;
    try {
      const ordensParaEnviar = Object.fromEntries(Object.entries(ordens).map(([id, ordem]) => [id, { acao: ordem.acao, alvo: ordem.alvo || null }]));
      novaBatalha = (await api('batalha', 'jogarTurno', { corpo: { ordens: ordensParaEnviar } })).batalha;
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
      setAnimando(false);
      return;
    }

    // Reproduz cada ação do turno com uma pausa, na ordem em que aconteceram no servidor
    setRegistro((linhas) => [...linhas, { chave: 'turno' + novaBatalha.turno, turno: novaBatalha.turno }]);
    for (const [indice, evento] of novaBatalha.eventos.entries()) {
      const chave = novaBatalha.turno + '-' + indice;
      const atingidos = evento.resultados.map((resultado) => resultado.alvo).filter((id) => id !== evento.ator);
      const ehApoio = evento.resultados.some((resultado) => ['cura', 'escudo', 'provocar'].includes(resultado.efeito));
      setQuemAge(evento.ator);
      setSetaDaAcao(evento.ator && atingidos.length ? { de: evento.ator, para: atingidos, apoio: ehApoio } : null);
      if (evento.ator) animar([evento.ator], ehApoio ? 'cura' : 'atacar', chave + 'ator');
      evento.resultados.forEach((resultado) => {
        if (resultado.variacao < 0) animar([resultado.alvo], 'dano', chave);
        else if (resultado.efeito === 'cura') animar([resultado.alvo], 'cura', chave);
        else if (resultado.efeito === 'escudo') animar([resultado.alvo], 'escudo', chave);
      });
      setVidaDuranteAnimacao((atuais) => ({ ...atuais, ...Object.fromEntries(evento.resultados.map((resultado) => [resultado.alvo, { vida: resultado.vida, escudo: resultado.escudo }])) }));
      setNumerosFlutuantes(Object.fromEntries(evento.resultados.map((resultado) => [resultado.alvo, { ...resultado, chave }])));
      setRegistro((linhas) => [...linhas, {
        chave, rival: evento.ator?.startsWith('b'), combo: evento.combo,
        texto: evento.ator ? evento.texto.replace(batalha.unidades.find((unidade) => unidade.id === evento.ator).nome, nomes[evento.ator]) : evento.texto,
        detalhes: evento.resultados.map((resultado) => descreverResultado(resultado, nomes)),
      }]);
      if (!reduzirMovimento) await esperar(PAUSA_ENTRE_ACOES);
    }

    setQuemAge(null);
    setSetaDaAcao(null);
    setNumerosFlutuantes({});
    setVidaDuranteAnimacao({});
    setBatalha(novaBatalha);
    setOrdens(ordensIniciais(novaBatalha));
    setSelecionada((atual) => (novaBatalha.unidades.some((unidade) => unidade.id === atual && unidade.vida > 0) ? atual : primeiraViva(novaBatalha, 'a')));
    setAnimando(false);
    if (novaBatalha.vencedor) {
      const ladoVencedor = { a: 'a', b: 'b' }[novaBatalha.vencedor];
      if (ladoVencedor) animar(novaBatalha.unidades.filter((unidade) => unidade.lado === ladoVencedor && unidade.vida > 0).map((unidade) => unidade.id), 'vitoria', 'fim');
      atualizarSessao();
    }
  }

  async function jogarDeNovo() {
    try {
      const resposta = batalha.modo === 'arena'
        ? await api('batalha', 'iniciarNaArena', { corpo: { arena: batalha.arena } })
        : await api('batalha', 'iniciarContraDesconhecido', { corpo: {} });
      setRegistro([]);
      setAnimacoes({});
      setBatalha(resposta.batalha);
      setOrdens(ordensIniciais(resposta.batalha));
      setSelecionada(primeiraViva(resposta.batalha, 'a'));
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    }
  }

  // ---------- setas sobre o palco ----------
  function seta(deId, paraId, classe, chave) {
    const origem = posicoes.cartoes[deId];
    const destino = posicoes.cartoes[paraId];
    if (!origem || !destino) return null;
    const centroOrigem = origem.x + origem.largura / 2;
    if (deId === paraId) {
      const topo = origem.y;
      return <path key={chave} className={classe} d={`M${centroOrigem - 26} ${topo + 6} C ${centroOrigem - 44} ${topo - 42}, ${centroOrigem + 44} ${topo - 42}, ${centroOrigem + 26} ${topo + 6}`} markerEnd="url(#ponta-da-seta)" />;
    }
    const destinoAcima = destino.y < origem.y;
    const yInicial = destinoAcima ? origem.y + 6 : origem.y + origem.altura - 6;
    const xFinal = destino.x + destino.largura / 2;
    const yFinal = destinoAcima ? destino.y + destino.altura - 8 : destino.y + 8;
    const meio = (yInicial + yFinal) / 2;
    return <path key={chave} className={classe} d={`M${centroOrigem} ${yInicial} C ${centroOrigem} ${meio}, ${xFinal} ${meio}, ${xFinal} ${yFinal}`} markerEnd="url(#ponta-da-seta)" />;
  }

  let setas = [];
  if (setaDaAcao) {
    setas = setaDaAcao.para.map((id, indice) => seta(setaDaAcao.de, id, setaDaAcao.apoio ? 'seta seta-apoio' : 'seta seta-dano', 'acao' + indice));
  } else if (unidadeSelecionada && previsao && !terminou) {
    const classe = previsao.tipo === 'inimigo' || previsao.tipo === 'todos_inimigos' ? 'seta' : 'seta seta-apoio';
    setas = previsao.ids.map((id, indice) => seta(unidadeSelecionada.id, id, classe, 'previsao' + indice));
  }

  // ---------- cartão de cada criatura ----------
  function cartao(unidade) {
    const ehMinha = unidade.lado === 'a';
    const numero = numerosFlutuantes[unidade.id];
    const ordem = ordens[unidade.id] || { acao: 'basico', alvo: '' };
    const previsaoDaUnidade = ehMinha && unidade.vida > 0 ? alvosPrevistos(unidade, ordem, unidades) : null;
    const habilidadeEscolhida = ehMinha ? unidade.habilidades.find((habilidade) => String(habilidade.id) === String(ordem.acao)) : null;
    const estaNaMira = !!previsao && !setaDaAcao && !terminou && previsao.ids.includes(unidade.id);
    const podeSerMirada = !ehMinha && !!unidadeSelecionada && previsao?.tipo === 'inimigo' && unidade.vida > 0 && !animando && !terminou;
    const classes = ['unidade', ehMinha ? 'unidade-minha' : 'unidade-rival', unidade.vida <= 0 && 'desmaiada', quemAge === unidade.id && 'agindo',
      unidadeSelecionada?.id === unidade.id && !terminou && 'selecionada', estaNaMira && 'mirada', podeSerMirada && 'miravel'].filter(Boolean).join(' ');

    let textoDoAlvo = '';
    if (previsaoDaUnidade) {
      const textosFixos = { todos_inimigos: 'todos os rivais', todos_aliados: 'todo o time', si: 'ela mesma' };
      const nomeDoAlvo = unidades.find((outra) => outra.id === previsaoDaUnidade.ids[0])?.nome || '?';
      textoDoAlvo = textosFixos[previsaoDaUnidade.tipo] || nomeDoAlvo + (previsaoDaUnidade.forcado ? ' (provocação)' : previsaoDaUnidade.automatico ? ' (auto)' : '');
    }
    const interativo = ehMinha || podeSerMirada;

    return (
      <div key={unidade.id} ref={(elemento) => { cartoesRef.current[unidade.id] = elemento; }} className={classes}
           onClick={() => clicarNoCartao(unidade)} role={interativo ? 'button' : undefined} tabIndex={interativo ? 0 : undefined}
           onKeyDown={(evento) => { if (evento.target === evento.currentTarget && (evento.key === 'Enter' || evento.key === ' ')) { evento.preventDefault(); clicarNoCartao(unidade); } }}
           aria-pressed={ehMinha ? unidadeSelecionada?.id === unidade.id : undefined}
           aria-label={ehMinha ? unidade.nome + ': selecionar' : podeSerMirada ? 'Mirar em ' + unidade.nome : undefined}>
        {numero && numero.variacao !== 0 && <span key={numero.chave} className={'flutuante flutuante-' + numero.efeito}>{numero.variacao > 0 ? '+' + numero.variacao : numero.variacao}</span>}
        <Criatura modelo={unidade.modelo} lado={unidade.lado} acao={animacoes[unidade.id]} desmaiado={unidade.vida <= 0} rotulo={unidade.especie} />
        <strong className="unidade-nome">{unidade.nome}</strong>
        <span className="sub">{unidade.especie !== unidade.nome ? unidade.especie + ' · ' : ''}Nv {unidade.nivel} · Vel {unidade.velocidade}</span>
        <Barra valor={unidade.vida} maximo={unidade.vida_max} extra={unidade.escudo} tipo="vida" rotulo={'Vida de ' + unidade.nome} />
        <span className="vida-em-numero">{unidade.vida}/{unidade.vida_max}{unidade.escudo > 0 ? ' +' + unidade.escudo : ''}</span>
        <span className="marcas">
          {unidade.provocando > 0 && <span className="selo-status selo-provoca" title="Provocando: atrai ataques de alvo único">Provoca</span>}
          {unidade.veneno && <span className="selo-status selo-veneno" title={'Dano por turno: ' + unidade.veneno.dano}>Tonto {unidade.veneno.turnos}</span>}
        </span>
        {ehMinha && unidade.vida > 0 && !terminou && (
          <div className="ordem" onClick={(evento) => evento.stopPropagation()}>
            <select aria-label={'Ação de ' + unidade.nome} value={ordem.acao} disabled={animando}
                    onFocus={() => setSelecionada(unidade.id)} onChange={(evento) => { setSelecionada(unidade.id); mudarOrdem(unidade.id, 'acao', evento.target.value); }}>
              <option value="basico">Ataque básico</option>
              {unidade.habilidades.map((habilidade) => (
                <option key={habilidade.id} value={habilidade.id} disabled={habilidade.espera > 0}>
                  {habilidade.nome}{habilidade.assinatura ? ' ★' : ''}{habilidade.espera > 0 ? ' (espera ' + habilidade.espera + ')' : ''}
                </option>
              ))}
            </select>
            {previsaoDaUnidade?.tipo === 'aliado' ? (
              <select aria-label={'Aliado alvo de ' + unidade.nome} value={ordem.alvo} disabled={animando} onFocus={() => setSelecionada(unidade.id)} onChange={(evento) => mudarOrdem(unidade.id, 'alvo', evento.target.value)}>
                <option value="">Aliado: automático</option>
                {minhas.filter((aliada) => aliada.vida > 0).map((aliada) => <option key={aliada.id} value={aliada.id}>{aliada.nome}</option>)}
              </select>
            ) : (
              <span className="texto-do-alvo">Alvo: {textoDoAlvo}</span>
            )}
            {habilidadeEscolhida?.assinatura && <small className="dica-de-combo" title={unidade.combo.descricao}>Combo: {unidade.combo.nome}</small>}
          </div>
        )}
      </div>
    );
  }

  const titulo = batalha.modo === 'arena' ? `Arena ${batalha.arena}: ${batalha.rival.local}` : `${batalha.rival.nome} (${batalha.rival.local})`;
  const recompensa = batalha.recompensa;

  return (
    <>
      <div className="cabecalho-pagina">
        <div>
          <h1>{titulo}</h1>
          <p>Turno {batalha.turno} de no máximo {batalha.turnos_maximos}. {batalha.cuidado_conta ? 'Fome, energia e bônus de comida contam nesta arena.' : 'Partida justa: fome, energia e bônus não contam.'}</p>
        </div>
        <Link className="botao-mini" to="/arenas">Sair da batalha</Link>
      </div>
      {aviso && <p className={'aviso aviso-' + aviso.tipo} role="alert">{aviso.texto}</p>}

      <div className="palco-da-batalha" ref={palcoRef} style={{ backgroundImage: `url(${caminhoNoSite('assets/img/mapas/' + batalha.mapa + '.svg')})` }}>
        <div className="fileira" aria-label="Adversários">{rivais.map(cartao)}</div>
        <div className="fileira" aria-label="Seu time">{minhas.map(cartao)}</div>
        <svg className="camada-das-setas" width={posicoes.largura} height={posicoes.altura} aria-hidden="true">
          <defs>
            <marker id="ponta-da-seta" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="5" markerHeight="5" orient="auto-start-reverse">
              <path d="M1 1 L9 5 L1 9 Z" fill="context-stroke" />
            </marker>
          </defs>
          {setas}
        </svg>
      </div>

      {!terminou && (
        <div className="barra-do-turno">
          <p className="sub">Toque numa criatura sua para ver a seta do alvo. Depois toque num rival para mirar nele.</p>
          <button className="botao botao-grande" type="button" onClick={executarTurno} disabled={animando}>{animando ? 'Resolvendo…' : 'Executar turno'}</button>
        </div>
      )}

      {terminou && (
        <section className={'resultado ' + (batalha.vencedor === 'a' ? 'resultado-vitoria' : 'resultado-derrota')}>
          <h2>{{ a: 'Vitória!', b: 'Derrota', empate: 'Empate' }[batalha.vencedor]}</h2>
          {recompensa && (
            <p>
              {recompensa.moedas > 0 && `+${recompensa.moedas} moedas e `}+{recompensa.xp} XP para o time.
              {recompensa.primeira_vitoria && ' Próxima arena liberada.'}
              {recompensa.subiram_de_nivel.length > 0 && ' Subiram de nível: ' + recompensa.subiram_de_nivel.join(', ') + '.'}
            </p>
          )}
          <p className="sub">A batalha cansou o time. Cuide dele em Meu time.</p>
          <div className="linha-botoes">
            {batalha.modo !== 'amigo' && <button className="botao" type="button" onClick={jogarDeNovo}>{batalha.modo === 'arena' ? 'Jogar de novo' : 'Outro adversário'}</button>}
            <Link className="botao-mini" to="/arenas">Voltar às arenas</Link>
            <Link className="botao-mini" to="/time">Cuidar do time</Link>
          </div>
        </section>
      )}

      <section className="painel espaco-acima">
        <h2>Registro da batalha</h2>
        {registro.length === 0 && <p className="sub">As ações aparecem aqui, na ordem em que acontecem.</p>}
        <ul className="registro-da-batalha" aria-live="polite">
          {registro.map((linha) => linha.turno
            ? <li key={linha.chave} className="registro-turno">Turno {linha.turno}</li>
            : <li key={linha.chave} className={linha.rival ? 'registro-rival' : ''}>{linha.combo && <span className="selo-combo">Combo {linha.combo}</span>} {linha.texto}{linha.detalhes.length ? ': ' + linha.detalhes.join(', ') : ''}</li>)}
        </ul>
      </section>
    </>
  );
}
