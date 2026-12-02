import { caminhoNoSite } from '../api.js';

// Ilustração 2D da criatura (PNG em assets/img/criaturas/<modelo>.png).
// Parada, ela balança de leve. Na batalha, "acao" ({ tipo, chave }) toca uma animação curta:
// atacar, dano, cura ou escudo. A chave muda a cada ação, o que reinicia a animação.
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
