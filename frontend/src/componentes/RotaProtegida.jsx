import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useSessao } from '../sessao.jsx';

// Páginas que exigem login (e, se "somenteAdmin", papel de administrador)
export default function RotaProtegida({ somenteAdmin = false }) {
  const { carregada, usuario } = useSessao();
  const local = useLocation();

  if (!carregada) return <p className="carregando">Carregando…</p>;
  if (!usuario) return <Navigate to={'/entrar?voltar=' + encodeURIComponent(local.pathname)} replace />;
  if (somenteAdmin && usuario.papel !== 'admin') return <p className="aviso aviso-erro">Acesso restrito a administradores.</p>;
  return <Outlet />;
}
