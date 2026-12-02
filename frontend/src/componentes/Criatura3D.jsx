import { useEffect, useRef, useState } from 'react';
import { palco, suportaWebGL, Vista } from '../3d/palco.js';
import { caminhoNoSite } from '../api.js';

export default function Criatura3D({ modelo, lado = 'a', acao = null, desmaiado = false, zoom = 1, rotulo = '', className = '' }) {
  const ref = useRef(null);
  const vista = useRef(null);
  const [semWebGL] = useState(() => !suportaWebGL());

  useEffect(() => {
    if (semWebGL || !ref.current) return undefined;
    const novaVista = new Vista(ref.current, modelo, { lado, zoom });
    novaVista.desmaiado = desmaiado;
    palco().registrar(novaVista);
    vista.current = novaVista;
    const observador = new IntersectionObserver(([entrada]) => { novaVista.visivel = entrada.isIntersecting; });
    observador.observe(ref.current);
    return () => { observador.disconnect(); palco().remover(novaVista); novaVista.descartar(); vista.current = null; };
  }, [modelo, lado, zoom, semWebGL]);

  useEffect(() => { if (vista.current && acao) vista.current.acao(acao.tipo); }, [acao?.chave]);
  useEffect(() => { if (vista.current) vista.current.desmaiado = desmaiado; }, [desmaiado]);

  if (semWebGL) return <img className={'criatura3d ' + className} src={caminhoNoSite('assets/img/criaturas/' + modelo + '.png')} alt={rotulo} />;
  return <canvas ref={ref} className={'criatura3d ' + className} role="img" aria-label={rotulo} />;
}
