import { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { api } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';

export default function RedefinirSenha() {
  useTitulo('Nova senha');
  const [parametros] = useSearchParams();
  const token = parametros.get('token') || '';
  const navegar = useNavigate();
  const [tokenValido, setTokenValido] = useState(null);

  useEffect(() => {
    api('auth', 'validarToken', { parametros: { token } }).then((resposta) => setTokenValido(resposta.valido)).catch(() => setTokenValido(false));
  }, [token]);

  const { aoEnviar, erros, aviso, enviando } = useFormulario(async (formulario) => {
    await api('auth', 'redefinirSenha', { corpo: { ...dadosDoFormulario(formulario), token } });
    navegar('/entrar');
  });

  if (tokenValido === null) return <p className="carregando">Conferindo o link…</p>;

  return (
    <div className="painel estreito">
      <h1>Nova senha</h1>
      {!tokenValido ? (
        <>
          <p className="aviso aviso-erro" role="alert">Este link é inválido ou expirou.</p>
          <Link className="botao" to="/recuperar-senha">Pedir um novo link</Link>
        </>
      ) : (
        <form onSubmit={aoEnviar} noValidate>
          <Aviso aviso={aviso} />
          <Campo rotulo="Nova senha" nome="senha" tipo="password" erro={erros.senha} required minLength={8} maxLength={72} pattern="(?=.*[A-Za-z])(?=.*\d).{8,72}"
                 autoComplete="new-password" ajuda="Mínimo de 8, com letras e números." mensagemDeErro="Use ao menos 8 caracteres, com letras e números." />
          <Campo rotulo="Repita a nova senha" nome="confirmar_senha" tipo="password" erro={erros.confirmar_senha} required maxLength={72} igualA="senha" autoComplete="new-password" />
          <button className="botao botao-largo" type="submit" disabled={enviando}>Salvar nova senha</button>
        </form>
      )}
    </div>
  );
}
