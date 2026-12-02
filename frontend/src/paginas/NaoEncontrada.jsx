import { Link } from 'react-router-dom';
import useTitulo from '../componentes/useTitulo.js';

export default function NaoEncontrada() {
  useTitulo('Página não encontrada');
  return (
    <div className="painel estreito">
      <h1>Página não encontrada</h1>
      <p>Confira o endereço ou volte para o <Link to="/">início</Link>.</p>
    </div>
  );
}
