import { useState } from 'react';
import { api, caminhoNoSite } from '../api.js';
import { useSessao } from '../sessao.jsx';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';
import Icone from '../componentes/Icone.jsx';

export default function Perfil() {
  useTitulo('Meu perfil');
  const { usuario, atualizarSessao } = useSessao();
  const [previa, setPrevia] = useState(null);
  const [copiado, setCopiado] = useState(false);

  const formularioDaFoto = useFormulario(async (formulario) => {
    await api('usuario', 'atualizarFoto', { formulario: new FormData(formulario) });
    await atualizarSessao();
    formulario.reset();
    formularioDaFoto.setAviso({ tipo: 'ok', texto: 'Foto atualizada.' });
  });

  const formularioDoNome = useFormulario(async (formulario) => {
    await api('usuario', 'atualizarNome', { corpo: dadosDoFormulario(formulario) });
    await atualizarSessao();
    formularioDoNome.setAviso({ tipo: 'ok', texto: 'Dados salvos.' });
  });

  function escolherFoto(evento) {
    const arquivo = evento.target.files[0];
    evento.target.setCustomValidity(arquivo && arquivo.size > 2 * 1024 * 1024 ? 'Imagem maior que 2 MB.' : '');
    setPrevia(arquivo ? URL.createObjectURL(arquivo) : null);
  }

  async function copiarCodigo() {
    await navigator.clipboard?.writeText(usuario.codigo_time).catch(() => {});
    setCopiado(true);
    setTimeout(() => setCopiado(false), 2000);
  }

  const fotoAtual = previa || (usuario.foto ? caminhoNoSite(usuario.foto) : caminhoNoSite('assets/img/criaturas/voltuga.png'));

  return (
    <>
      <h1 className="titulo-pagina"><Icone nome="rosto" tamanho={40} /> Meu perfil</h1>
      <div className="grade-duas">
        <section className="painel">
          <h2>Foto</h2>
          <div className="linha-foto">
            <img className="foto-perfil" src={fotoAtual} alt="Sua foto de perfil" width="96" height="96" />
            <p>JPG, PNG ou WebP, até 2 MB. A imagem é salva em arquivo no servidor.</p>
          </div>
          <form onSubmit={formularioDaFoto.aoEnviar} noValidate>
            <Aviso aviso={formularioDaFoto.aviso} />
            <Campo rotulo="Escolher imagem" nome="foto" tipo="file" accept="image/jpeg,image/png,image/webp" required erro={formularioDaFoto.erros.foto}
                   mensagemDeErro="Escolha uma imagem de até 2 MB." onChange={escolherFoto} />
            <button className="botao" type="submit" disabled={formularioDaFoto.enviando}>Salvar foto</button>
          </form>
        </section>
        <div>
          <section className="painel">
            <h2>Dados</h2>
            <form onSubmit={formularioDoNome.aoEnviar} noValidate>
              <Aviso aviso={formularioDoNome.aviso} />
              <Campo rotulo="Nome" nome="nome" erro={formularioDoNome.erros.nome} required minLength={2} maxLength={60} defaultValue={usuario.nome} mensagemDeErro="Informe seu nome (2 a 60 letras)." />
              <Campo rotulo="E-mail" nome="email_exibido" value={usuario.email} disabled readOnly />
              <button className="botao" type="submit" disabled={formularioDoNome.enviando}>Salvar dados</button>
            </form>
          </section>
          <section className="painel espaco-acima">
            <h2>Código do seu time</h2>
            <p>Passe este código para um amigo: com ele, a pessoa desafia o seu time.</p>
            <p className="linha-botoes"><code className="codigo-do-time">{usuario.codigo_time}</code><button className="botao-secundario" type="button" onClick={copiarCodigo}>{copiado ? 'Copiado' : 'Copiar'}</button></p>
            <p>Moedas: <strong>{usuario.moedas}</strong> · Arenas vencidas: <strong>{usuario.arena_max}</strong></p>
          </section>
        </div>
      </div>
    </>
  );
}
