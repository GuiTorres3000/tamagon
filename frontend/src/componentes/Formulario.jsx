import { useState } from 'react';

// Validação no navegador (atributos HTML + confirmação de campo) e exibição dos erros devolvidos pelo PHP.
export function useFormulario(enviar) {
  const [erros, setErros] = useState({});
  const [aviso, setAviso] = useState(null);
  const [enviando, setEnviando] = useState(false);

  async function aoEnviar(evento) {
    evento.preventDefault();
    const formulario = evento.currentTarget;
    setAviso(null);

    const errosDoNavegador = {};
    for (const campo of formulario.elements) {
      if (!campo.name) continue;
      const confirmaOutro = campo.dataset.igualA;
      campo.setCustomValidity(confirmaOutro && campo.value !== formulario.elements[confirmaOutro]?.value ? 'Os valores não conferem.' : '');
      if (!campo.checkValidity()) {
        errosDoNavegador[campo.name] = campo.validity.customError ? campo.validationMessage : campo.dataset.mensagemDeErro || 'Confira este campo.';
      }
    }
    setErros(errosDoNavegador);
    if (Object.keys(errosDoNavegador).length) return;

    setEnviando(true);
    try {
      await enviar(formulario);
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
      setErros(erro.campos || {});
    } finally {
      setEnviando(false);
    }
  }

  return { aoEnviar, erros, aviso, setAviso, enviando };
}

// Transforma os campos do formulário num objeto { nome: valor }
export const dadosDoFormulario = (formulario) => Object.fromEntries(new FormData(formulario));

export function Aviso({ aviso }) {
  if (!aviso) return null;
  return <p className={'aviso aviso-' + aviso.tipo} role={aviso.tipo === 'erro' ? 'alert' : 'status'}>{aviso.texto}</p>;
}

// Campo com rótulo, ajuda e erro. "mensagemDeErro" é o texto mostrado quando a validação do navegador falha.
export function Campo({ rotulo, nome, erro, ajuda, mensagemDeErro, igualA, tipo = 'text', children, ...atributos }) {
  const id = 'campo-' + nome;
  const propriedades = {
    id, name: nome, 'aria-invalid': erro ? 'true' : undefined, 'aria-describedby': erro ? id + '-erro' : ajuda ? id + '-ajuda' : undefined,
    'data-mensagem-de-erro': mensagemDeErro, 'data-igual-a': igualA, ...atributos,
  };
  let controle;
  if (tipo === 'select') controle = <select {...propriedades}>{children}</select>;
  else if (tipo === 'textarea') controle = <textarea {...propriedades} />;
  else controle = <input type={tipo} {...propriedades} />;

  return (
    <div className={'campo' + (erro ? ' campo-com-erro' : '')}>
      <label htmlFor={id}>{rotulo}</label>
      {controle}
      {ajuda && !erro && <small id={id + '-ajuda'} className="ajuda">{ajuda}</small>}
      {erro && <small id={id + '-erro'} className="mensagem-de-erro">{erro}</small>}
    </div>
  );
}
