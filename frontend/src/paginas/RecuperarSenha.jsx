import { Link } from 'react-router-dom';
import { api } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';

export default function RecuperarSenha() {
  useTitulo('Recuperar senha');
  const { aoEnviar, erros, aviso, setAviso, enviando } = useFormulario(async (formulario) => {
    const resposta = await api('auth', 'esqueciSenha', { corpo: dadosDoFormulario(formulario) });
    formulario.reset();
    setAviso({ tipo: 'ok', texto: resposta.mensagem });
  });

  return (
    <div className="painel estreito">
      <h1>Recuperar senha</h1>
      <p>Informe seu e-mail. Se ele estiver cadastrado, enviamos um link que vale por 1 hora.</p>
      <form onSubmit={aoEnviar} noValidate>
        <Aviso aviso={aviso} />
        <Campo rotulo="E-mail" nome="email" tipo="email" erro={erros.email} required maxLength={120} autoComplete="email" autoFocus mensagemDeErro="Informe um e-mail válido." />
        <button className="botao botao-largo" type="submit" disabled={enviando}>Enviar link</button>
      </form>
      <p className="espaco-acima"><Link to="/entrar">Voltar para o login</Link></p>
    </div>
  );
}
