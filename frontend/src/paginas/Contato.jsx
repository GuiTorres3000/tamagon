import { useState } from 'react';
import { api } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';
import Icone from '../componentes/Icone.jsx';

export default function Contato() {
  useTitulo('Fale conosco');
  const { usuario } = useSessao();
  const [tamanhoDaMensagem, setTamanhoDaMensagem] = useState(0);
  const { aoEnviar, erros, aviso, setAviso, enviando } = useFormulario(async (formulario) => {
    const resposta = await api('contato', 'enviar', { corpo: dadosDoFormulario(formulario) });
    formulario.reset();
    setTamanhoDaMensagem(0);
    setAviso({ tipo: 'ok', texto: resposta.mensagem });
  });

  return (
    <div className="painel estreito">
      <h1 className="titulo-pagina"><Icone nome="carta" tamanho={40} /> Fale conosco</h1>
      <p>Responderemos pelo e-mail informado.</p>
      <form onSubmit={aoEnviar} noValidate>
        <Aviso aviso={aviso} />
        <div className="grade-duas">
          <Campo rotulo="Nome" nome="nome" erro={erros.nome} required minLength={2} maxLength={60} autoComplete="name" defaultValue={usuario?.nome} mensagemDeErro="Informe seu nome." />
          <Campo rotulo="E-mail" nome="email" tipo="email" erro={erros.email} required maxLength={120} autoComplete="email" defaultValue={usuario?.email} mensagemDeErro="Informe um e-mail válido." />
        </div>
        <Campo rotulo="Assunto" nome="assunto" tipo="select" erro={erros.assunto} required defaultValue="" mensagemDeErro="Escolha um assunto.">
          <option value="">Escolha</option>
          <option value="duvida">Dúvida</option>
          <option value="sugestao">Sugestão</option>
          <option value="problema">Problema no jogo</option>
          <option value="outro">Outro</option>
        </Campo>
        <Campo rotulo="Mensagem" nome="mensagem" tipo="textarea" rows={6} erro={erros.mensagem} required minLength={10} maxLength={2000}
               ajuda={`${tamanhoDaMensagem} de 2000 caracteres. Mínimo de 10.`} mensagemDeErro="Escreva ao menos 10 caracteres."
               onChange={(evento) => setTamanhoDaMensagem(evento.target.value.length)} />
        {/* Campo escondido: pessoas não veem, robôs preenchem */}
        <div className="campo-isca" aria-hidden="true"><label htmlFor="site">Não preencha</label><input id="site" name="site" tabIndex={-1} autoComplete="off" /></div>
        <button className="botao" type="submit" disabled={enviando}>{enviando ? 'Enviando…' : 'Enviar mensagem'}</button>
      </form>
    </div>
  );
}
