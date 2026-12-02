import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { api, caminhoNoSite } from '../api.js';
import { useSessao } from '../sessao.jsx';
import Icone from './Icone.jsx';

// Um "botão" do menu: ícone em cima, nome embaixo (como os ícones da tela de um bichinho virtual).
function Atalho({ para, icone, texto, fim = false, children }) {
  return (
    <NavLink to={para} end={fim} className="atalho">
      <Icone nome={icone} tamanho={28} />
      <span>{texto}{children}</span>
    </NavLink>
  );
}

export default function Layout() {
  const { usuario, itensNoCarrinho, atualizarSessao } = useSessao();
  const [menuAberto, setMenuAberto] = useState(false);
  const local = useLocation();
  const navegar = useNavigate();

  useEffect(() => { setMenuAberto(false); window.scrollTo(0, 0); }, [local.pathname]);

  async function sair() {
    await api('auth', 'sair', { corpo: {} }).catch(() => {});
    await atualizarSessao();
    navegar('/');
  }

  return (
    <>
      <a className="pular-para-conteudo" href="#conteudo">Ir para o conteúdo</a>
      <header className="topo">
        <Link className="logo" to="/"><img src={caminhoNoSite('assets/img/favicon.svg')} alt="" width="34" height="34" /> Tamagon</Link>
        <button className="botao-menu" type="button" aria-expanded={menuAberto} aria-controls="menu-principal" onClick={() => setMenuAberto(!menuAberto)}>Menu</button>
        <nav id="menu-principal" className={'menu' + (menuAberto ? ' menu-aberto' : '')} aria-label="Principal">
          <div className="atalhos">
            <Atalho para="/criaturas" icone="ovo" texto="Criaturas" />
            {usuario && <Atalho para="/time" icone="coracao" texto="Meu time" />}
            {usuario && <Atalho para="/arenas" icone="espada" texto="Batalhar" />}
            <Atalho para="/loja" icone="loja" texto="Loja" />
            {usuario && (
              <Atalho para="/carrinho" icone="cesta" texto="Carrinho">
                {itensNoCarrinho > 0 && <span className="contador">{itensNoCarrinho}</span>}
              </Atalho>
            )}
            <Atalho para="/contato" icone="carta" texto="Contato" />
            {usuario?.papel === 'admin' && <Atalho para="/admin" icone="coroa" texto="Admin" fim />}
            {usuario?.papel === 'admin' && <Atalho para="/admin/logs" icone="caderno" texto="Logs" />}
          </div>
          <div className="menu-direita">
            {usuario ? (
              <>
                <span className="chip-moedas" title="Suas moedas"><Icone nome="moeda" tamanho={20} /> {usuario.moedas}</span>
                <NavLink to="/perfil" className="link-perfil">
                  {usuario.foto ? <img src={caminhoNoSite(usuario.foto)} alt="" className="avatar" /> : <Icone nome="rosto" tamanho={26} />}
                  {usuario.nome.split(' ')[0]}
                </NavLink>
                <button type="button" className="botao-link" onClick={sair}>Sair</button>
              </>
            ) : (
              <>
                <NavLink to="/entrar" className="link-perfil"><Icone nome="rosto" tamanho={26} /> Entrar</NavLink>
                <Link className="botao botao-claro" to="/cadastro">Criar conta</Link>
              </>
            )}
          </div>
        </nav>
      </header>
      <main id="conteudo" className="conteudo">
        <Outlet />
      </main>
      <footer className="rodape">
        <div>
          <strong className="titulo-pixel">Tamagon</strong>
          <p>Projeto acadêmico de jogo web feito com PHP, MySQL e React.</p>
        </div>
        <nav aria-label="Rodapé">
          <Link to="/termos">Termos e privacidade</Link>
          <Link to="/termos#plagio">Política de plágio</Link>
          <Link to="/contato">Fale conosco</Link>
        </nav>
      </footer>
    </>
  );
}
