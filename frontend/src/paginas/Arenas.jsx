import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import Icone from '../componentes/Icone.jsx';

export default function Arenas() {
  useTitulo('Batalhar');
  const navegar = useNavigate();
  const [arenas, setArenas] = useState(null);
  const [aviso, setAviso] = useState(null);
  const [codigoDoAmigo, setCodigoDoAmigo] = useState('');
  const [ocupado, setOcupado] = useState(false);

  useEffect(() => {
    api('batalha', 'arenas').then((resposta) => setArenas(resposta.arenas)).catch((erro) => setAviso({ tipo: 'erro', texto: erro.message }));
  }, []);

  async function iniciar(comando, corpo = {}) {
    setOcupado(true);
    setAviso(null);
    try {
      const resposta = await api('batalha', comando, { corpo });
      navegar('/batalha', { state: { batalha: resposta.batalha } });
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
      setOcupado(false);
    }
  }

  function desafiarAmigo(evento) {
    evento.preventDefault();
    const codigo = codigoDoAmigo.trim().toUpperCase();
    if (!/^[A-Z0-9]{8}$/.test(codigo)) {
      setAviso({ tipo: 'erro', texto: 'O código tem 8 letras ou números.' });
      return;
    }
    iniciar('iniciarContraAmigo', { codigo });
  }

  if (!arenas) return <p className="carregando">{aviso?.texto || 'Carregando arenas…'}</p>;

  return (
    <>
      <div className="cabecalho-pagina">
        <div>
          <h1 className="titulo-pagina"><Icone nome="espada" tamanho={40} /> Batalhar</h1>
          <p>Vença uma arena para liberar a próxima. Repetir uma arena vencida paga metade.</p>
        </div>
      </div>
      {aviso && <p className={'aviso aviso-' + aviso.tipo} role="alert">{aviso.texto}</p>}

      <div className="grade-duas">
        <section className="painel">
          <h2>Desafiar um amigo</h2>
          <p>Peça o código do time dele (fica no perfil). Fome e energia não contam aqui.</p>
          <form className="formulario-em-linha" onSubmit={desafiarAmigo}>
            <label htmlFor="codigo">Código</label>
            <input id="codigo" value={codigoDoAmigo} onChange={(evento) => setCodigoDoAmigo(evento.target.value)} maxLength={8} placeholder="ABCD2345" required autoComplete="off" />
            <button className="botao" disabled={ocupado} type="submit">Desafiar</button>
          </form>
        </section>
        <section className="painel">
          <h2>Enfrentar um desconhecido</h2>
          <p>Sorteamos o time de outra pessoa do Tamagon. Se não houver ninguém, aparece um visitante.</p>
          <button className="botao" type="button" disabled={ocupado} onClick={() => iniciar('iniciarContraDesconhecido')}>Procurar adversário</button>
        </section>
      </div>

      <h2 className="espaco-acima">Arenas</h2>
      <div className="lista-de-arenas">
        {arenas.map((arena) => (
          <article key={arena.numero} className={'arena' + (arena.liberada ? '' : ' arena-bloqueada') + (arena.vencida ? ' arena-vencida' : '')}>
            <img className="arena-mapa" src={caminhoNoSite('assets/img/mapas/' + arena.mapa + '.svg')} alt="" />
            <div className="arena-informacoes">
              <h3>{arena.numero}. {arena.nome}</h3>
              <p className="sub">{arena.treinador} · {arena.recompensa.moedas} moedas e {arena.recompensa.xp} XP</p>
              <div className="mini-time">
                {arena.especies.map((slug) => <img key={slug} src={caminhoNoSite('assets/img/criaturas/' + slug + '.png')} alt={slug} width="40" height="40" />)}
              </div>
            </div>
            <div className="arena-acoes">
              {arena.vencida && <span className="selo-vencida">Vencida</span>}
              {arena.liberada
                ? <button className="botao" type="button" disabled={ocupado} onClick={() => iniciar('iniciarNaArena', { arena: arena.numero })}>Desafiar</button>
                : <span className="sub">Bloqueada</span>}
            </div>
          </article>
        ))}
      </div>
    </>
  );
}
