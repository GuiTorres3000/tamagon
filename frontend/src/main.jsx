import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { PASTA_DO_SITE } from './api.js';
import { ProvedorDeSessao } from './sessao.jsx';
import Layout from './componentes/Layout.jsx';
import RotaProtegida from './componentes/RotaProtegida.jsx';
import Inicio from './paginas/Inicio.jsx';
import Criaturas from './paginas/Criaturas.jsx';
import Loja from './paginas/Loja.jsx';
import Detalhe from './paginas/Detalhe.jsx';
import Termos from './paginas/Termos.jsx';
import Contato from './paginas/Contato.jsx';
import Entrar from './paginas/Entrar.jsx';
import Cadastro from './paginas/Cadastro.jsx';
import RecuperarSenha from './paginas/RecuperarSenha.jsx';
import RedefinirSenha from './paginas/RedefinirSenha.jsx';
import Perfil from './paginas/Perfil.jsx';
import Carrinho from './paginas/Carrinho.jsx';
import Time from './paginas/Time.jsx';
import CriaturaDetalhe from './paginas/CriaturaDetalhe.jsx';
import Arenas from './paginas/Arenas.jsx';
import Batalha from './paginas/Batalha.jsx';
import Admin from './paginas/Admin.jsx';
import Logs from './paginas/Logs.jsx';
import NaoEncontrada from './paginas/NaoEncontrada.jsx';
import './estilo.css';

createRoot(document.getElementById('raiz')).render(
  <React.StrictMode>
    <BrowserRouter basename={PASTA_DO_SITE.replace(/\/$/, '') || '/'}>
      <ProvedorDeSessao>
        <Routes>
          <Route element={<Layout />}>
            {/* públicas */}
            <Route index element={<Inicio />} />
            <Route path="criaturas" element={<Criaturas />} />
            <Route path="loja" element={<Loja />} />
            <Route path="detalhe/:tipo/:id" element={<Detalhe />} />
            <Route path="termos" element={<Termos />} />
            <Route path="contato" element={<Contato />} />
            <Route path="entrar" element={<Entrar />} />
            <Route path="cadastro" element={<Cadastro />} />
            <Route path="recuperar-senha" element={<RecuperarSenha />} />
            <Route path="redefinir-senha" element={<RedefinirSenha />} />
            {/* com login */}
            <Route element={<RotaProtegida />}>
              <Route path="perfil" element={<Perfil />} />
              <Route path="carrinho" element={<Carrinho />} />
              <Route path="time" element={<Time />} />
              <Route path="criatura/:id" element={<CriaturaDetalhe />} />
              <Route path="arenas" element={<Arenas />} />
              <Route path="batalha" element={<Batalha />} />
            </Route>
            {/* só administrador */}
            <Route element={<RotaProtegida somenteAdmin />}>
              <Route path="admin" element={<Admin />} />
              <Route path="admin/logs" element={<Logs />} />
            </Route>
            <Route path="*" element={<NaoEncontrada />} />
          </Route>
        </Routes>
      </ProvedorDeSessao>
    </BrowserRouter>
  </React.StrictMode>
);
