import { Link, Navigate, useNavigate } from 'react-router-dom';
import { api, definirTokenCsrf } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';
import Icone from '../componentes/Icone.jsx';

export default function Cadastro() {
  useTitulo('Criar conta');
  const { usuario, atualizarSessao } = useSessao();
  const navegar = useNavigate();

  const { aoEnviar, erros, aviso, enviando } = useFormulario(async (formulario) => {
    const resposta = await api('auth', 'cadastrar', { corpo: dadosDoFormulario(formulario) });
    definirTokenCsrf(resposta.csrf);
    await atualizarSessao();
    navegar('/time');
  });

  if (usuario) return <Navigate to="/time" replace />;

  return (
    <div className="painel estreito">
      <h1 className="titulo-pagina"><Icone nome="ovo" tamanho={40} /> Criar conta</h1>
      <p>Você começa com 4 criaturas (3 no time), 120 moedas e um kit de cuidado.</p>
      <form onSubmit={aoEnviar} noValidate>
        <Aviso aviso={aviso} />
        <Campo rotulo="Nome" nome="nome" erro={erros.nome} required minLength={2} maxLength={60} autoComplete="name" mensagemDeErro="Informe seu nome (2 a 60 letras)." />
        <Campo rotulo="E-mail" nome="email" tipo="email" erro={erros.email} required maxLength={120} autoComplete="email" mensagemDeErro="Informe um e-mail válido." />
        <div className="grade-duas">
          <Campo rotulo="Senha" nome="senha" tipo="password" erro={erros.senha} required minLength={8} maxLength={72} pattern="(?=.*[A-Za-z])(?=.*\d).{8,72}"
                 autoComplete="new-password" ajuda="Mínimo de 8, com letras e números." mensagemDeErro="Use ao menos 8 caracteres, com letras e números." />
          <Campo rotulo="Repita a senha" nome="confirmar_senha" tipo="password" erro={erros.confirmar_senha} required maxLength={72} igualA="senha" autoComplete="new-password" />
        </div>
        <div className={'caixa-de-marcar' + (erros.aceitou_termos ? ' campo-com-erro' : '')}>
          <input id="aceitou_termos" name="aceitou_termos" type="checkbox" value="1" required data-mensagem-de-erro="É preciso aceitar os termos para criar a conta." />
          <label htmlFor="aceitou_termos">Li e aceito os <Link to="/termos" target="_blank">termos de serviço e a política de privacidade</Link>.</label>
          {erros.aceitou_termos && <small className="mensagem-de-erro">{erros.aceitou_termos}</small>}
        </div>
        <button className="botao botao-largo" type="submit" disabled={enviando}>{enviando ? 'Criando…' : 'Criar conta'}</button>
      </form>
      <p className="espaco-acima">Já tem conta? <Link to="/entrar">Entrar</Link></p>
    </div>
  );
}
