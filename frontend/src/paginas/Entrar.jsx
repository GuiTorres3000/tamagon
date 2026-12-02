import { Link, Navigate, useNavigate, useSearchParams } from 'react-router-dom';
import { api, definirTokenCsrf } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';
import Icone from '../componentes/Icone.jsx';

// Só aceita voltar para caminhos internos (evita redirecionar para outro site)
export const destinoSeguro = (destino) => (destino && /^\/(?!\/)/.test(destino) ? destino : '/time');

export default function Entrar() {
  useTitulo('Entrar');
  const { usuario, atualizarSessao } = useSessao();
  const [parametros] = useSearchParams();
  const navegar = useNavigate();
  const destino = destinoSeguro(parametros.get('voltar'));

  const { aoEnviar, erros, aviso, enviando } = useFormulario(async (formulario) => {
    const resposta = await api('auth', 'entrar', { corpo: dadosDoFormulario(formulario) });
    definirTokenCsrf(resposta.csrf);
    await atualizarSessao();
    navegar(destino);
  });

  if (usuario) return <Navigate to={destino} replace />;

  return (
    <div className="painel estreito">
      <h1 className="titulo-pagina"><Icone nome="rosto" tamanho={40} /> Entrar</h1>
      <form onSubmit={aoEnviar} noValidate>
        <Aviso aviso={aviso} />
        <Campo rotulo="E-mail" nome="email" tipo="email" erro={erros.email} required maxLength={120} autoComplete="email" autoFocus mensagemDeErro="Informe um e-mail válido." />
        <Campo rotulo="Senha" nome="senha" tipo="password" erro={erros.senha} required maxLength={72} autoComplete="current-password" mensagemDeErro="Informe sua senha." />
        <button className="botao botao-largo" type="submit" disabled={enviando}>{enviando ? 'Entrando…' : 'Entrar'}</button>
      </form>
      <p className="espaco-acima"><Link to="/recuperar-senha">Esqueci minha senha</Link></p>
      <p>Ainda não tem conta? <Link to="/cadastro">Criar conta</Link></p>
    </div>
  );
}
