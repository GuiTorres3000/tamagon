import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import Icone from '../componentes/Icone.jsx';

const PASSOS = [
  { icone: 'maca', titulo: 'Cuide de cada uma', texto: 'Fome e energia baixas deixam a criatura mais fraca nas arenas. Compre comida e descanso na loja com as moedas que ganha.' },
  { icone: 'espada', titulo: 'Batalhe em equipe', texto: 'Escolha a ordem de cada criatura e execute o turno. Quem tem mais velocidade age primeiro, e é aí que os combos acontecem.' },
  { icone: 'estrela', titulo: 'Escolha a evolução', texto: 'Cada criatura evolui por um de dois ramos e muda de forma e de papel: mais dano, mais velocidade, mais resistência ou mais apoio.' },
];

export default function Inicio() {
  useTitulo(null);
  const { usuario } = useSessao();
  const [especies, setEspecies] = useState([]);

  useEffect(() => { api('catalogo', 'especies').then((resposta) => setEspecies(resposta.especies)).catch(() => {}); }, []);

  return (
    <>
      <section className="destaque">
        <div>
          <p className="selo-destaque">Seu bichinho virtual de batalha</p>
          <h1>Cuide do time.<br />Vença no turno certo.</h1>
          <p className="texto-grande">Tamagon junta o carinho de um bichinho virtual com batalhas por turnos. Você alimenta, faz descansar e leva três criaturas para a arena. A ordem em que elas agem decide quando o combo dispara.</p>
          <div className="linha-botoes">
            {usuario
              ? <><Link className="botao botao-grande" to="/time"><Icone nome="coracao" /> Ver meu time</Link><Link className="botao-secundario" to="/arenas"><Icone nome="espada" /> Batalhar</Link></>
              : <><Link className="botao botao-grande" to="/cadastro"><Icone nome="ovo" /> Criar conta e chocar 4 criaturas</Link><Link className="botao-secundario" to="/entrar">Já tenho conta</Link></>}
          </div>
        </div>

        <div className="aparelho">
          <span className="aparelho-argola" aria-hidden="true" />
          <div className="tela-lcd fileira-vitrine" aria-label="As criaturas do Tamagon">
            {especies.map((especie) => (
              <Link key={especie.id_especie} to={'/detalhe/especie/' + especie.id_especie} title={especie.nome}>
                <img src={caminhoNoSite(especie.imagem)} alt={especie.nome} />
              </Link>
            ))}
          </div>
          <div className="aparelho-botoes" aria-hidden="true"><span /><span /><span /></div>
        </div>
      </section>

      <section className="grade-tres">
        {PASSOS.map((passo) => (
          <div key={passo.titulo} className="painel painel-com-icone">
            <span className="bolha-icone"><Icone nome={passo.icone} tamanho={40} /></span>
            <h2>{passo.titulo}</h2>
            <p>{passo.texto}</p>
          </div>
        ))}
      </section>

      <section className="painel faixa">
        <div className="titulo-com-icone">
          <span className="bolha-icone"><Icone nome="coroa" tamanho={40} /></span>
          <div>
            <h2>Três jeitos de jogar</h2>
            <p>Enfrente os oito treinadores das arenas, desafie um amigo com o código do time dele ou encare o time de um desconhecido. Contra pessoas, o cuidado não conta: vence quem joga melhor.</p>
          </div>
        </div>
        <Link className="botao-secundario" to="/criaturas"><Icone nome="ovo" /> Conhecer as criaturas</Link>
      </section>
    </>
  );
}
