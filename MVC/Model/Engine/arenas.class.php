<?php
// Arenas contra treinadores simulados.
// Cada criatura do treinador: [espécie, ramo (0 = sem evolução), quantos nós do ramo, nível]
class Arenas
{
    const LISTA = [
        1 => ['nome' => 'Praça do Parque',   'treinador' => 'Zé do Parque',   'mapa' => 'parque',  'escala' => 0.70, 'unidades' => [['voltuga', 0, 0, 1], ['macaquito', 0, 0, 1], ['patoco', 0, 0, 1]]],
        2 => ['nome' => 'Quintal da Marta',  'treinador' => 'Dona Marta',     'mapa' => 'quintal', 'escala' => 0.85, 'unidades' => [['topeta', 0, 0, 1], ['patoco', 0, 0, 2], ['macaquito', 0, 0, 1]]],
        3 => ['nome' => 'Beira do Lago',     'treinador' => 'Pescador Tito',  'mapa' => 'lago',    'escala' => 0.90, 'unidades' => [['topeta', 1, 1, 2], ['voltuga', 2, 1, 2], ['patoco', 1, 1, 2]]],
        4 => ['nome' => 'Feira Livre',       'treinador' => 'Rita da Feira',  'mapa' => 'feira',   'escala' => 1.06, 'unidades' => [['macaquito', 2, 1, 3], ['patoco', 2, 2, 3], ['topeta', 2, 1, 3]]],
        5 => ['nome' => 'Ponte Velha',       'treinador' => 'Capitão Bento',  'mapa' => 'ponte',   'escala' => 0.97, 'unidades' => [['voltuga', 1, 2, 3], ['macaquito', 1, 2, 3], ['topeta', 2, 2, 3]]],
        6 => ['nome' => 'Ginásio Municipal', 'treinador' => 'Treinadora Lia', 'mapa' => 'ginasio', 'escala' => 1.06, 'unidades' => [['voltuga', 2, 2, 4], ['topeta', 2, 2, 4], ['patoco', 1, 2, 4]]],
        7 => ['nome' => 'Torre do Relógio',  'treinador' => 'Mestre Otávio',  'mapa' => 'torre',   'escala' => 0.89, 'unidades' => [['voltuga', 1, 3, 5], ['macaquito', 2, 2, 4], ['patoco', 1, 3, 5]]],
        8 => ['nome' => 'Torneio Final',     'treinador' => 'Campeã Valéria', 'mapa' => 'torneio', 'escala' => 1.07, 'unidades' => [['macaquito', 2, 3, 5], ['topeta', 2, 3, 5], ['patoco', 1, 3, 5]]],
    ];

    public static function quantidade(): int
    {
        return count(self::LISTA);
    }

    public static function recompensa(int $numeroDaArena): array
    {
        return ['moedas' => 15 + 5 * $numeroDaArena, 'xp' => 25 + 5 * $numeroDaArena];
    }

    // Assinatura + os primeiros nós do ramo escolhido
    public static function habilidadesDoTreinador(array $habilidadesDaEspecie, int $ramo, int $nosDoRamo): array
    {
        return array_values(array_filter($habilidadesDaEspecie, fn($habilidade) =>
            (int)$habilidade['ramo'] === 0 || ($ramo > 0 && (int)$habilidade['ramo'] === $ramo && (int)$habilidade['tier'] <= $nosDoRamo)));
    }

    public static function unidadesDoTreinador(int $numeroDaArena): array
    {
        $arena = self::LISTA[$numeroDaArena];
        $especies = Especie::todasPorSlug();
        $habilidadesPorEspecie = Habilidade::todasPorEspecie();
        $unidades = [];
        foreach ($arena['unidades'] as $posicao => [$slug, $ramo, $nosDoRamo, $nivel]) {
            $especie = $especies[$slug];
            $habilidades = self::habilidadesDoTreinador($habilidadesPorEspecie[(int)$especie['id_especie']], $ramo, $nosDoRamo);
            $unidades[] = Unidade::montar('b', $posicao, $especie, $habilidades, ['nivel' => $nivel, 'escala' => $arena['escala']]);
        }
        return $unidades;
    }

    // Time sorteado (pela semente) para quando não há outro jogador disponível
    public static function unidadesDoVisitante(int $nivel, int $semente): array
    {
        $especies = Especie::listarTodos();
        $habilidadesPorEspecie = Habilidade::todasPorEspecie();
        mt_srand($semente);
        shuffle($especies);
        $nosDoRamo = max(0, min(3, $nivel - 1));
        $unidades = [];
        foreach (array_slice($especies, 0, Criatura::TAMANHO_DO_TIME) as $posicao => $especie) {
            $habilidades = self::habilidadesDoTreinador($habilidadesPorEspecie[(int)$especie['id_especie']], mt_rand(1, 2), $nosDoRamo);
            $unidades[] = Unidade::montar('b', $posicao, $especie, $habilidades, ['nivel' => $nivel]);
        }
        mt_srand();
        return $unidades;
    }
}
