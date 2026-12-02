import { useEffect, useState } from 'react';
import { api } from '../api.js';
import useTitulo from '../componentes/useTitulo.js';
import Icone from '../componentes/Icone.jsx';

// Últimas linhas de logs/app.log, atualizando sozinha a cada 3 segundos
export default function Logs() {
  useTitulo('Logs');
  const [linhas, setLinhas] = useState([]);
  const [filtro, setFiltro] = useState('');
  const [atualizarSozinho, setAtualizarSozinho] = useState(true);

  useEffect(() => {
    const carregar = () => api('log', 'ultimas').then((resposta) => setLinhas(resposta.linhas)).catch(() => {});
    carregar();
    if (!atualizarSozinho) return undefined;
    const intervalo = setInterval(carregar, 3000);
    return () => clearInterval(intervalo);
  }, [atualizarSozinho]);

  const termo = filtro.trim().toLowerCase();
  const visiveis = linhas.filter((linha) => !termo || linha.toLowerCase().includes(termo));

  return (
    <>
      <div className="cabecalho-pagina">
        <div>
          <h1 className="titulo-pagina"><Icone nome="caderno" tamanho={40} /> Logs</h1>
          <p>Últimas 200 ações de <code>logs/app.log</code>, da mais nova para a mais antiga.</p>
        </div>
        <div className="filtros">
          <div className="campo campo-em-linha"><label htmlFor="filtro-log">Filtrar</label><input id="filtro-log" value={filtro} onChange={(evento) => setFiltro(evento.target.value)} placeholder="ex.: batalha, login, 403" /></div>
          <label className="caixa-de-marcar"><input type="checkbox" checked={atualizarSozinho} onChange={(evento) => setAtualizarSozinho(evento.target.checked)} /> Atualizar a cada 3 s</label>
        </div>
      </div>
      <pre className="painel log-arquivo">{visiveis.join('\n') || 'Nenhuma linha.'}</pre>
    </>
  );
}
