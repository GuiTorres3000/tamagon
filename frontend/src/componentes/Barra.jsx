// Barra horizontal (vida, fome, energia, experiência). "extra" desenha o escudo depois da vida.
export default function Barra({ valor, maximo, tipo = 'vida', rotulo, extra = 0 }) {
  const porcentagem = maximo > 0 ? Math.max(0, Math.min(100, (valor / maximo) * 100)) : 0;
  const porcentagemExtra = maximo > 0 ? Math.max(0, Math.min(100 - porcentagem, (extra / maximo) * 100)) : 0;
  return (
    <div className={'barra barra-' + tipo} role="meter" aria-valuemin={0} aria-valuemax={maximo} aria-valuenow={valor} aria-label={rotulo}>
      <span className="barra-cheia" style={{ width: porcentagem + '%' }} />
      {porcentagemExtra > 0 && <span className="barra-escudo" style={{ width: porcentagemExtra + '%' }} />}
    </div>
  );
}
