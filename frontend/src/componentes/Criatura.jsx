import { caminhoNoSite } from '../api.js';

export default function Criatura({ modelo, lado = 'a', acao = null, desmaiado = false, rotulo = '', className = '' }) {
  const classes = ['criatura', 'criatura-lado-' + lado, desmaiado ? 'criatura-desmaiada' : '', className].filter(Boolean).join(' ');
  return (
    <span className={classes}>
      <img
        key={acao?.chave || 'parada'}
        className={acao ? 'criatura-acao-' + acao.tipo : ''}
        src={caminhoNoSite('assets/img/criaturas/' + modelo + '.png')}
        alt={rotulo}
        draggable="false"
      />
    </span>
  );
}
