<?php
// IA dos treinadores simulados. Gera ordens no mesmo formato do jogador; o Motor valida igual.
class Bot
{
    public static function decidir(array &$estado, string $lado): array
    {
        $ordens = [];
        $ladoRival = $lado === 'a' ? 'b' : 'a';
        foreach (Motor::vivas($estado, $lado) as $unidade) {
            $aliadas = Motor::vivas($estado, $lado);
            $rivais = Motor::vivas($estado, $ladoRival);
            $prontas = array_values(array_filter($unidade['habilidades'], fn($habilidade) => Motor::estaPronta($unidade, $habilidade)));
            $maisFerida = self::maisFerida($aliadas);
            $proporcaoDaMaisFerida = $maisFerida['vida'] / $maisFerida['vida_max'];

            $ordens[$unidade['id']] = self::curarOuProteger($prontas, $maisFerida, $proporcaoDaMaisFerida)
                ?? self::atacarComHabilidade($estado, $prontas, $aliadas, $rivais)
                ?? ['acao' => 'basico', 'alvo' => self::maisFraca($rivais)];
        }
        return $ordens;
    }

    private static function curarOuProteger(array $prontas, array $maisFerida, float $proporcao): ?array
    {
        foreach ($prontas as $habilidade) {
            if ($habilidade['efeito'] === 'cura' && $proporcao < 0.6) {
                return ['acao' => $habilidade['id'], 'alvo' => $habilidade['alvo'] === 'aliado' ? $maisFerida['id'] : null];
            }
        }
        foreach ($prontas as $habilidade) {
            if ($habilidade['efeito'] === 'escudo' && ($maisFerida['vida'] + $maisFerida['escudo']) / $maisFerida['vida_max'] < 0.85) {
                return ['acao' => $habilidade['id'], 'alvo' => $maisFerida['id']];
            }
        }
        return null;
    }

    // 75% de chance de usar a habilidade ofensiva mais forte que estiver pronta
    private static function atacarComHabilidade(array &$estado, array $prontas, array $aliadas, array $rivais): ?array
    {
        $alguemProvocando = (bool)array_filter($aliadas, fn($aliada) => $aliada['provocando'] > 0);
        $ofensivas = array_values(array_filter($prontas, fn($habilidade) =>
            in_array($habilidade['efeito'], ['dano', 'veneno'], true) || ($habilidade['efeito'] === 'provocar' && !$alguemProvocando)));
        if (!$ofensivas || Motor::sortear($estado) >= 0.75) {
            return null;
        }
        usort($ofensivas, fn($primeira, $segunda) => $segunda['valor'] <=> $primeira['valor']);
        $escolhida = $ofensivas[0];
        $alvo = null;
        if ($escolhida['alvo'] === 'inimigo') {
            $alvo = $escolhida['efeito'] === 'veneno' ? self::melhorAlvoParaVeneno($rivais) : self::maisFraca($rivais);
        }
        return ['acao' => $escolhida['id'], 'alvo' => $alvo];
    }

    private static function maisFraca(array $unidades): ?string
    {
        usort($unidades, fn($primeira, $segunda) => ($primeira['vida'] + $primeira['escudo']) <=> ($segunda['vida'] + $segunda['escudo']));
        return $unidades[0]['id'] ?? null;
    }

    private static function maisFerida(array $unidades): array
    {
        usort($unidades, fn($primeira, $segunda) => ($primeira['vida'] / $primeira['vida_max']) <=> ($segunda['vida'] / $segunda['vida_max']));
        return $unidades[0];
    }

    // Prefere quem ainda não está envenenado; entre essas, a de mais vida
    private static function melhorAlvoParaVeneno(array $unidades): ?string
    {
        usort($unidades, fn($primeira, $segunda) => [$primeira['veneno'] !== null, -$primeira['vida']] <=> [$segunda['veneno'] !== null, -$segunda['vida']]);
        return $unidades[0]['id'] ?? null;
    }
}
