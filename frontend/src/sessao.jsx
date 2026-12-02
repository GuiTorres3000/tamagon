import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { api, definirTokenCsrf } from './api.js';

// Quem está logado, quantos itens tem no carrinho e o token CSRF. Disponível em qualquer página.
const ContextoDaSessao = createContext(null);

export function ProvedorDeSessao({ children }) {
  const [sessao, setSessao] = useState({ carregada: false, usuario: null, itensNoCarrinho: 0 });

  const atualizarSessao = useCallback(async () => {
    try {
      const resposta = await api('auth', 'sessao');
      definirTokenCsrf(resposta.csrf);
      setSessao({ carregada: true, usuario: resposta.usuario, itensNoCarrinho: resposta.itens_no_carrinho });
    } catch {
      setSessao({ carregada: true, usuario: null, itensNoCarrinho: 0 });
    }
  }, []);

  useEffect(() => { atualizarSessao(); }, [atualizarSessao]);

  return <ContextoDaSessao.Provider value={{ ...sessao, atualizarSessao }}>{children}</ContextoDaSessao.Provider>;
}

export const useSessao = () => useContext(ContextoDaSessao);
