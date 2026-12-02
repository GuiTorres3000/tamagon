import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import { PAPEIS, imagemDaEvolucao } from './constantes.js';
import Icone from '../componentes/Icone.jsx';

// Listagem pública 1: espécies, com filtro por papel
export default function Criaturas() {
  useTitulo('Criaturas');
  const [especies, setEspecies] = useState(null);
  const [papel, setPapel] = useState('');

  useEffect(() => { api('catalogo', 'especies').then((resposta) => setEspecies(resposta.especies)).catch(() => setEspecies([])); }, []);

  const visiveis = (especies || []).filter((especie) => !papel || especie.papel === papel);

  return (
    <>
      <div className="cabecalho-pagina">
        <div>
          <h1 className="titulo-pagina"><Icone nome="ovo" tamanho={40} /> Criaturas</h1>
          <p>Cada espécie tem um papel, um combo próprio e duas evoluções possíveis.</p>
        </div>
        <div className="campo campo-em-linha">
          <label htmlFor="filtro-papel">Papel</label>
          <select id="filtro-papel" value={papel} onChange={(evento) => setPapel(evento.target.value)}>
            <option value="">Todos</option>
            {Object.entries(PAPEIS).map(([valor, rotulo]) => <option key={valor} value={valor}>{rotulo}</option>)}
          </select>
        </div>
      </div>
      {especies === null && <p className="carregando">Carregando…</p>}
      {especies && visiveis.length === 0 && <p className="painel">Nenhuma criatura com esse papel.</p>}
      <div className="grade-cartoes">
        {visiveis.map((especie) => (
          <Link key={especie.id_especie} className="cartao cartao-link" to={'/detalhe/especie/' + especie.id_especie}>
            <div className="cartao-topo"><img src={caminhoNoSite(especie.imagem)} alt="" width="130" height="130" /></div>
            <div className="cartao-corpo">
              <div className="titulo-com-selo"><h2>{especie.nome}</h2><span className="selo">{PAPEIS[especie.papel]}</span></div>
              <p>{especie.descricao}</p>
              <div className="evolucoes">
                {[1, 2].map((ramo) => (
                  <span key={ramo} className="evolucao"><img src={caminhoNoSite(imagemDaEvolucao(especie, ramo))} alt="" width="40" height="40" />{especie['forma' + ramo + '_nome']}</span>
                ))}
              </div>
              <p className="atributos">Vida {especie.vida_base} · Ataque {especie.ataque_base} · Velocidade {especie.velocidade_base}</p>
            </div>
          </Link>
        ))}
      </div>
    </>
  );
}
