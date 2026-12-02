import { useEffect, useRef, useState } from 'react';
import { api, caminhoNoSite } from '../api.js';
import Icone from './Icone.jsx';

const SUGESTOES = ['Oi! Tudo bem?', 'Tá com fome?', 'Vamos brincar?', 'Eu gosto muito de você!', 'O que você fez hoje?'];

// Chat com a criatura. A conversa fica salva no servidor, então ela lembra do que vocês falaram.
// "aoResponder" avisa a página quando a criatura fala (para animar o retrato).
export default function Conversa({ criatura, aoResponder }) {
  const [mensagens, setMensagens] = useState(null);
  const [texto, setTexto] = useState('');
  const [pensando, setPensando] = useState(false);
  const [erro, setErro] = useState(null);
  const fimDaConversa = useRef(null);
  const campo = useRef(null);
  const imagem = caminhoNoSite('assets/img/criaturas/' + criatura.forma.modelo + '.png');

  useEffect(() => {
    api('conversa', 'historico', { parametros: { id_criatura: criatura.id_criatura } })
      .then((resposta) => setMensagens(resposta.mensagens))
      .catch((falha) => { setMensagens([]); setErro(falha.message); });
  }, [criatura.id_criatura]);

  // Rola para a última mensagem só dentro da caixa do chat
  useEffect(() => {
    const caixa = fimDaConversa.current?.parentElement;
    if (caixa) caixa.scrollTop = caixa.scrollHeight;
  }, [mensagens, pensando]);

  async function falar(conteudo) {
    const mensagem = conteudo.trim();
    if (!mensagem || pensando) return;
    setErro(null);
    setTexto('');
    setPensando(true);
    // Mostra a mensagem do dono na hora; troca pela versão salva quando o servidor responder
    const provisoria = { id_mensagem: 'enviando', autor: 'dono', texto: mensagem };
    setMensagens((atuais) => [...atuais, provisoria]);
    try {
      const resposta = await api('conversa', 'falar', { corpo: { id_criatura: criatura.id_criatura, texto: mensagem } });
      setMensagens((atuais) => [...atuais.filter((item) => item !== provisoria), ...resposta.mensagens]);
      aoResponder?.();
    } catch (falha) {
      setMensagens((atuais) => atuais.filter((item) => item !== provisoria));
      setTexto(mensagem);
      setErro(falha.message);
    } finally {
      setPensando(false);
      campo.current?.focus();
    }
  }

  async function esquecer() {
    if (!window.confirm(`Apagar toda a conversa? ${criatura.apelido} vai esquecer tudo o que vocês falaram.`)) return;
    try {
      await api('conversa', 'esquecer', { corpo: { id_criatura: criatura.id_criatura } });
      setMensagens([]);
    } catch (falha) {
      setErro(falha.message);
    }
  }

  const ultimaDaCriatura = [...(mensagens || [])].reverse().find((mensagem) => mensagem.autor === 'criatura');

  return (
    <section id="conversa" className="painel conversa espaco-acima">
      <div className="faixa">
        <h2 className="titulo-pagina"><Icone nome="balao" tamanho={32} /> Conversar com {criatura.apelido}</h2>
        {mensagens?.length > 0 && <button className="botao-mini" type="button" onClick={esquecer}>Esquecer conversa</button>}
      </div>
      <p className="sub">Cada espécie tem seu jeito de falar e {criatura.apelido} lembra do que vocês conversaram. Com fome ou cansaço, o humor muda. Não escreva dados pessoais: as mensagens vão para a IA.</p>

      <div className="tela-lcd tela-da-conversa">
        <ol className="lista-de-mensagens" aria-live="polite">
          {mensagens === null && <li className="sub">Carregando a conversa…</li>}
          {mensagens?.length === 0 && <li className="conversa-vazia">Diga oi para {criatura.apelido}!</li>}
          {mensagens?.map((mensagem) => (
            <li key={mensagem.id_mensagem} className={'mensagem mensagem-' + mensagem.autor}>
              {mensagem.autor === 'criatura' && <span className="mensagem-rosto"><img src={imagem} alt="" /></span>}
              <p className="balao">
                <span className="visualmente-escondido">{mensagem.autor === 'dono' ? 'Você: ' : criatura.apelido + ': '}</span>
                {mensagem.texto}
              </p>
            </li>
          ))}
          {pensando && (
            <li className="mensagem mensagem-criatura">
              <span className="mensagem-rosto"><img src={imagem} alt="" /></span>
              <p className="balao balao-pensando" aria-label={criatura.apelido + ' está pensando'}><span /><span /><span /></p>
            </li>
          )}
          <li ref={fimDaConversa} aria-hidden="true" />
        </ol>
      </div>

      <div className="sugestoes">
        {SUGESTOES.map((sugestao) => (
          <button key={sugestao} className="botao-mini" type="button" disabled={pensando} onClick={() => falar(sugestao)}>{sugestao}</button>
        ))}
      </div>

      <form className="formulario-da-conversa" onSubmit={(evento) => { evento.preventDefault(); falar(texto); }}>
        <label htmlFor="campo-conversa" className="visualmente-escondido">Mensagem para {criatura.apelido}</label>
        <input id="campo-conversa" ref={campo} value={texto} onChange={(evento) => setTexto(evento.target.value)}
               maxLength={300} placeholder={'Fale com ' + criatura.apelido + '…'} autoComplete="off" required />
        <button className="botao" type="submit" disabled={pensando || !texto.trim()}>Falar</button>
      </form>
      {erro && <p className="aviso aviso-erro" role="alert">{erro}</p>}
      {ultimaDaCriatura && (
        <p className="sub">{ultimaDaCriatura.fonte === 'gemini' ? 'Respostas geradas por IA (Google Gemini).' : 'IA indisponível agora: respostas prontas, com o jeito da espécie.'}</p>
      )}
    </section>
  );
}
