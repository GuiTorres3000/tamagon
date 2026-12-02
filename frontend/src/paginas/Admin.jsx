import { useCallback, useEffect, useState } from 'react';
import { api } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import { Aviso, Campo, dadosDoFormulario, useFormulario } from '../componentes/Formulario.jsx';
import { PAPEIS, TIPOS_DE_ITEM } from './constantes.js';
import Icone from '../componentes/Icone.jsx';

// Os três cadastros simples. Cada campo: [nome, rótulo, tipo, atributos de validação]
const CADASTROS = {
  especies: {
    titulo: 'Espécies', controller: 'especie', chave: 'id_especie', colunas: ['nome', 'papel', 'vida_base', 'ataque_base', 'velocidade_base', 'preco_adocao'],
    campos: (especies) => [
      ['nome', 'Nome', 'text', { required: true, minLength: 2, maxLength: 40 }],
      ['slug', 'Slug (usado nas imagens)', 'text', { required: true, pattern: '[a-z0-9-]{2,40}' }],
      ['descricao', 'Descrição', 'textarea', { required: true, minLength: 5, maxLength: 400 }],
      ['papel', 'Papel', 'select', { required: true, opcoes: PAPEIS }],
      ['cor', 'Cor', 'color', { required: true }],
      ['imagem', 'Imagem', 'text', { required: true, pattern: 'assets/img/[a-z0-9_/\\-]+\\.(png|svg|webp)' }],
      ['vida_base', 'Vida base', 'number', { required: true, min: 10, max: 500 }],
      ['ataque_base', 'Ataque base', 'number', { required: true, min: 1, max: 100 }],
      ['velocidade_base', 'Velocidade base', 'number', { required: true, min: 1, max: 50 }],
      ['preco_adocao', 'Preço de adoção', 'number', { required: true, min: 0, max: 9999 }],
      ['combo_nome', 'Nome do combo', 'text', { required: true, minLength: 2, maxLength: 60 }],
      ['combo_descricao', 'Descrição do combo', 'textarea', { required: true, minLength: 5, maxLength: 240 }],
      ['combo_gatilho', 'Gatilho do combo', 'select', { required: true, opcoes: { aliado_agiu: 'Parceira agiu antes', alvo_ferido: 'Alvo já ferido no turno' } }],
      ['combo_parceiro', 'Parceira do combo', 'select', { opcoes: Object.fromEntries(especies.map((especie) => [especie.id_especie, especie.nome])) }],
      ['combo_tipo', 'Tipo de combo', 'select', { required: true, opcoes: { area: 'Vira área', amplifica: 'Amplifica' } }],
      ['combo_mult', 'Multiplicador', 'number', { required: true, min: 0.1, max: 5, step: 0.01 }],
      ['forma1_nome', 'Evolução do ramo 1', 'text', { required: true, minLength: 2, maxLength: 40 }],
      ['forma1_slug', 'Slug da evolução 1', 'text', { required: true, pattern: '[a-z0-9-]{2,40}' }],
      ['forma2_nome', 'Evolução do ramo 2', 'text', { required: true, minLength: 2, maxLength: 40 }],
      ['forma2_slug', 'Slug da evolução 2', 'text', { required: true, pattern: '[a-z0-9-]{2,40}' }],
    ],
  },
  itens: {
    titulo: 'Itens', controller: 'item', chave: 'id_item', colunas: ['icone', 'nome', 'tipo', 'efeito_fome', 'efeito_energia', 'preco'],
    campos: () => [
      ['nome', 'Nome', 'text', { required: true, minLength: 2, maxLength: 40 }],
      ['icone', 'Ícone (emoji)', 'text', { required: true, maxLength: 8 }],
      ['descricao', 'Descrição', 'textarea', { required: true, minLength: 5, maxLength: 240 }],
      ['tipo', 'Tipo', 'select', { required: true, opcoes: TIPOS_DE_ITEM }],
      ['preco', 'Preço', 'number', { required: true, min: 1, max: 9999 }],
      ['efeito_fome', 'Recupera fome', 'number', { required: true, min: 0, max: 100 }],
      ['efeito_energia', 'Recupera energia', 'number', { required: true, min: 0, max: 100 }],
      ['buff_ataque', 'Bônus de ataque (0 a 0.5)', 'number', { required: true, min: 0, max: 0.5, step: 0.01 }],
    ],
  },
  habilidades: {
    titulo: 'Habilidades', controller: 'habilidade', chave: 'id_habilidade', colunas: ['especie', 'nome', 'ramo', 'tier', 'tipo', 'efeito', 'valor'],
    campos: (especies) => [
      ['id_especie', 'Espécie', 'select', { required: true, opcoes: Object.fromEntries(especies.map((especie) => [especie.id_especie, especie.nome])) }],
      ['nome', 'Nome', 'text', { required: true, minLength: 2, maxLength: 40 }],
      ['descricao', 'Descrição', 'textarea', { required: true, minLength: 5, maxLength: 240 }],
      ['ramo', 'Ramo (0 = assinatura)', 'number', { required: true, min: 0, max: 2 }],
      ['tier', 'Nível no ramo', 'number', { required: true, min: 0, max: 3 }],
      ['custo_pontos', 'Custo em pontos', 'number', { required: true, min: 0, max: 5 }],
      ['id_requisito', 'Requisito (id da habilidade anterior)', 'number', { min: 1 }],
      ['tipo', 'Tipo', 'select', { required: true, opcoes: { ativa: 'Ativa', passiva: 'Passiva', combo: 'Melhora o combo' } }],
      ['efeito', 'Efeito (ativa)', 'select', { opcoes: { dano: 'Dano', cura: 'Cura', escudo: 'Escudo', provocar: 'Provocar', veneno: 'Tontura' } }],
      ['alvo', 'Alvo (ativa)', 'select', { opcoes: { inimigo: 'Um inimigo', todos_inimigos: 'Todos os inimigos', aliado: 'Um aliado', todos_aliados: 'Todos os aliados', si: 'Si mesma' } }],
      ['stat', 'Atributo (passiva)', 'select', { opcoes: { vida: 'Vida', ataque: 'Ataque', velocidade: 'Velocidade' } }],
      ['valor', 'Valor', 'number', { required: true, min: 0, max: 20, step: 0.01 }],
      ['recarga', 'Recarga (turnos)', 'number', { required: true, min: 0, max: 6 }],
    ],
  },
};

export default function Admin() {
  useTitulo('Administração');
  const [aba, setAba] = useState('especies');
  const [registros, setRegistros] = useState([]);
  const [especies, setEspecies] = useState([]);
  const [editando, setEditando] = useState(undefined); // undefined = fechado, null = novo, objeto = edição
  const [aviso, setAviso] = useState(null);
  const cadastro = CADASTROS[aba];

  const carregar = useCallback(async () => {
    const [listaDeEspecies, listaDaAba] = await Promise.all([api('especie', 'listar'), api(CADASTROS[aba].controller, 'listar')]);
    setEspecies(listaDeEspecies.registros);
    setRegistros(listaDaAba.registros);
  }, [aba]);

  useEffect(() => { carregar().catch((erro) => setAviso({ tipo: 'erro', texto: erro.message })); }, [carregar]);

  const formulario = useFormulario(async (elemento) => {
    const dados = dadosDoFormulario(elemento);
    if (editando) dados.id = editando[cadastro.chave];
    await api(cadastro.controller, editando ? 'atualizar' : 'inserir', { corpo: dados });
    setAviso({ tipo: 'ok', texto: editando ? 'Registro atualizado.' : 'Registro criado.' });
    setEditando(undefined);
    carregar();
  });

  async function excluir(registro) {
    if (!window.confirm(`Excluir "${registro.nome}"? Esta ação não pode ser desfeita.`)) return;
    try {
      await api(cadastro.controller, 'excluir', { corpo: { id: registro[cadastro.chave] } });
      setAviso({ tipo: 'ok', texto: 'Registro excluído.' });
      carregar();
    } catch (erro) {
      setAviso({ tipo: 'erro', texto: erro.message });
    }
  }

  function trocarAba(novaAba) {
    setAba(novaAba);
    setEditando(undefined);
    setAviso(null);
  }

  return (
    <>
      <h1 className="titulo-pagina"><Icone nome="coroa" tamanho={40} /> Administração</h1>
      <div className="abas-admin" role="tablist">
        {Object.entries(CADASTROS).map(([chave, item]) => (
          <button key={chave} type="button" role="tab" aria-selected={aba === chave} className={aba === chave ? 'ativa' : ''} onClick={() => trocarAba(chave)}>{item.titulo}</button>
        ))}
      </div>
      <Aviso aviso={aviso} />

      {editando !== undefined && (
        <section className="painel espaco-abaixo">
          <h2>{editando ? 'Editar' : 'Novo registro em'} {cadastro.titulo.toLowerCase()}</h2>
          <form key={(editando?.[cadastro.chave] ?? 'novo') + aba} onSubmit={formulario.aoEnviar} noValidate>
            <Aviso aviso={formulario.aviso} />
            <div className="grade-duas">
              {cadastro.campos(especies).map(([nome, rotulo, tipo, { opcoes, ...validacao }]) => (
                <Campo key={nome} rotulo={rotulo} nome={nome} tipo={tipo} erro={formulario.erros[nome]} mensagemDeErro="Confira este campo."
                       defaultValue={editando?.[nome] ?? (tipo === 'color' ? '#5B6CF2' : '')} {...validacao}>
                  {opcoes && <><option value="">{validacao.required ? 'Escolha' : 'Nenhum'}</option>{Object.entries(opcoes).map(([valor, rotuloDaOpcao]) => <option key={valor} value={valor}>{rotuloDaOpcao}</option>)}</>}
                </Campo>
              ))}
            </div>
            <div className="linha-botoes">
              <button className="botao" type="submit" disabled={formulario.enviando}>Salvar</button>
              <button className="botao-secundario" type="button" onClick={() => setEditando(undefined)}>Cancelar</button>
            </div>
          </form>
        </section>
      )}

      <section className="painel">
        <div className="cabecalho-pagina">
          <h2>{cadastro.titulo}</h2>
          <button className="botao" type="button" onClick={() => setEditando(null)}>Novo registro</button>
        </div>
        <div className="tabela-rolavel">
          <table>
            <thead><tr><th>ID</th>{cadastro.colunas.map((coluna) => <th key={coluna}>{coluna}</th>)}<th></th></tr></thead>
            <tbody>
              {registros.map((registro) => (
                <tr key={registro[cadastro.chave]}>
                  <td>{registro[cadastro.chave]}</td>
                  {cadastro.colunas.map((coluna) => <td key={coluna}>{registro[coluna]}</td>)}
                  <td className="numero sem-quebra">
                    <button className="botao-mini" type="button" onClick={() => setEditando(registro)}>Editar</button>{' '}
                    <button className="botao-perigo" type="button" onClick={() => excluir(registro)}>Excluir</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
    </>
  );
}
