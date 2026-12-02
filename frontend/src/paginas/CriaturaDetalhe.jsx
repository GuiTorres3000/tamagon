import { useEffect, useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { api } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import Criatura from '../componentes/Criatura.jsx';
import Conversa from '../componentes/Conversa.jsx';

export default function CriaturaDetalhe() {
  const { id } = useParams();
  const local = useLocation();
  const [criatura, setCriatura] = useState(null);
  const [apelido, setApelido] = useState('');
  const [aviso, setAviso] = useState(null);
  const [acaoDoRetrato, setAcaoDoRetrato] = useState(null);
  useTitulo(criatura?.apelido);

  useEffect(() => {
    api('criatura', 'buscar', { parametros: { id } })
      .then((resposta) => { setCriatura(resposta.criatura); setApelido(resposta.criatura.apelido); })
      .catch((erro) => setAviso({ tipo: 'erro', texto: erro.message }));
  }, [id]);

  // Vindo do botão "Conversar" (link com #conversa), desce direto até o chat
  useEffect(() => {
    if (criatura && local.hash === '#conversa') document.getElementById('conversa')?.scrollIntoView({ block: 'start' });
  }, [criatura?.id_criatura, local.hash]); // eslint-disable-line react-hooks/exhaustive-deps

  if (!criatura) return <p className="carregando">{aviso?.texto || 'Carregando…'}</p>;

  const liberadas = new Set(criatura.habilidades_liberadas);
  const ramoEscolhido = criatura.forma.ramo || null;

  function situacaoDaHabilidade(habilidade) {
    if (liberadas.has(habilidade.id_habilidade)) return 'liberada';
    if (ramoEscolhido && habilidade.ramo !== ramoEscolhido) return 'outro-ramo';
    if (habilidade.id_requisito && !liberadas.has(habilidade.id_requisito)) return 'bloqueada';
    if (criatura.pontos < habilidade.custo_pontos) return 'sem-pontos';
    return 'disponivel';
  }

  async function evoluir(habilidade) {
    try {
      const resposta = await api('criatura', 'evoluir', { corpo: { id_criatura: criatura.id_criatura, id_habilidade: habilidade.id_habilidade } });
      setCriatura(resposta.criatura);
      setAviso({ tipo: 'ok', texto: habilidade.nome + ' liberada!' });
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    }
  }

  async function renomear(evento) {
    evento.preventDefault();
    try {
      const resposta = await api('criatura', 'renomear', { corpo: { id_criatura: criatura.id_criatura, apelido: apelido.trim() } });
      setCriatura(resposta.criatura);
      setAviso({ tipo: 'ok', texto: 'Apelido salvo.' });
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    }
  }

  const { especie, forma, atributos } = criatura;
  return (
    <>
      <p className="trilha"><Link to="/time">Meu time</Link> / {criatura.apelido}</p>
      {aviso && <p className={'aviso aviso-' + aviso.tipo} role={aviso.tipo === 'erro' ? 'alert' : 'status'}>{aviso.texto}</p>}
      <div className="detalhe">
        <div className="tela-lcd retrato"><Criatura modelo={forma.modelo} rotulo={forma.nome} acao={acaoDoRetrato} className="retrato-grande" /></div>
        <div>
          <h1>{criatura.apelido}</h1>
          <p className="sub">{forma.nome}{forma.ramo ? ' (evoluiu de ' + especie.nome + ')' : ''} · nível {criatura.nivel} · {criatura.pontos} ponto(s) para gastar</p>
          <p className="atributos">Vida {atributos.vida} · Ataque {atributos.ataque} · Velocidade {atributos.velocidade}</p>
          <p><strong>Combo {especie.combo_nome}:</strong> {especie.combo_descricao} (multiplicador {atributos.combo_mult})</p>
          <form className="formulario-em-linha" onSubmit={renomear}>
            <label htmlFor="apelido">Apelido</label>
            <input id="apelido" value={apelido} onChange={(evento) => setApelido(evento.target.value)} minLength={2} maxLength={30} required />
            <button className="botao-mini" type="submit">Salvar</button>
          </form>
        </div>
      </div>

      <Conversa criatura={criatura} aoResponder={() => setAcaoDoRetrato({ tipo: 'falar', chave: Date.now() })} />

      <h2 className="espaco-acima">Evolução</h2>
      <p>Cada nível dá 1 ponto. Liberar a primeira habilidade de um ramo evolui a criatura para a forma daquele ramo, e o outro ramo se fecha.</p>
      <div className="grade-duas">
        {[1, 2].map((ramo) => (
          <div key={ramo} className={'forma' + (forma.ramo === ramo ? ' forma-atual' : '') + (ramoEscolhido && ramoEscolhido !== ramo ? ' ramo-fechado' : '')}>
            <Criatura modelo={especie.formas[ramo].modelo} rotulo={especie.formas[ramo].nome} />
            <strong>{especie.formas[ramo].nome}</strong>
            <span className="sub">{forma.ramo === ramo ? 'Forma atual' : ramoEscolhido ? 'Caminho fechado' : 'Ramo ' + ramo}</span>
          </div>
        ))}
      </div>

      <h2 className="espaco-acima">Árvore de habilidades</h2>
      <div className="arvore">
        {[0, 1, 2].map((ramo) => (
          <div key={ramo} className={'ramo' + (ramoEscolhido && ramo > 0 && ramo !== ramoEscolhido ? ' ramo-fechado' : '')}>
            <h3>{ramo === 0 ? 'Assinatura' : 'Ramo ' + ramo + ': ' + especie.formas[ramo].nome}</h3>
            {criatura.arvore.filter((habilidade) => habilidade.ramo === ramo).map((habilidade) => {
              const situacao = situacaoDaHabilidade(habilidade);
              return (
                <div key={habilidade.id_habilidade} className={'no no-' + situacao}>
                  <strong>{habilidade.nome}</strong>
                  <span>{habilidade.descricao}</span>
                  {situacao === 'liberada' && <em>Liberada</em>}
                  {situacao === 'disponivel' && <button className="botao-mini" type="button" onClick={() => evoluir(habilidade)}>Liberar ({habilidade.custo_pontos} pt)</button>}
                  {situacao === 'sem-pontos' && <em>Custa {habilidade.custo_pontos} ponto(s)</em>}
                  {situacao === 'bloqueada' && <em>Libere a anterior</em>}
                  {situacao === 'outro-ramo' && <em>Outro ramo escolhido</em>}
                </div>
              );
            })}
          </div>
        ))}
      </div>
    </>
  );
}
