<?php
class Unidade
{
    const BONUS_POR_NIVEL = 0.06;

    public static function formaAtual(array $especie, array $habilidades): array
    {
        $ramo = 0;
        foreach ($habilidades as $habilidade) {
            $ramo = max($ramo, (int)$habilidade['ramo']);
        }
        $modelo = $ramo ? $especie['slug'] . '-' . $especie["forma{$ramo}_slug"] : $especie['slug'];
        return [
            'ramo'   => $ramo,
            'nome'   => $ramo ? $especie["forma{$ramo}_nome"] : $especie['nome'],
            'modelo' => $modelo,
            'imagem' => "assets/img/criaturas/$modelo.png",
        ];
    }

    public static function montar(string $lado, int $posicao, array $especie, array $habilidades, array $opcoes = []): array
    {
        $nivel = max(1, (int)($opcoes['nivel'] ?? 1));
        $cuidado = (float)($opcoes['cuidado'] ?? 1.0);
        $bonusAtaque = (float)($opcoes['bonus_ataque'] ?? 0.0);
        $escala = (float)($opcoes['escala'] ?? 1.0);
        $forma = self::formaAtual($especie, $habilidades);

        $bonusPassivo = ['vida' => 0.0, 'ataque' => 0.0, 'velocidade' => 0.0];
        $bonusDoCombo = 0.0;
        $ativas = [];
        foreach ($habilidades as $habilidade) {
            if ($habilidade['tipo'] === 'passiva') {
                $bonusPassivo[$habilidade['stat']] += (float)$habilidade['valor'];
            } elseif ($habilidade['tipo'] === 'combo') {
                $bonusDoCombo += (float)$habilidade['valor'];
            } else {
                $ativas[] = [
                    'id'         => (int)$habilidade['id_habilidade'],
                    'nome'       => $habilidade['nome'],
                    'descricao'  => $habilidade['descricao'],
                    'efeito'     => $habilidade['efeito'],
                    'alvo'       => $habilidade['alvo'],
                    'valor'      => (float)$habilidade['valor'],
                    'recarga'    => (int)$habilidade['recarga'],
                    'assinatura' => (int)$habilidade['ramo'] === 0,
                ];
            }
        }

        $multiplicadorDoNivel = 1 + self::BONUS_POR_NIVEL * ($nivel - 1);
        $vida = (int)round($especie['vida_base'] * $multiplicadorDoNivel * (1 + $bonusPassivo['vida']) * $escala);
        $ataque = round($especie['ataque_base'] * $multiplicadorDoNivel * (1 + $bonusPassivo['ataque'] + $bonusAtaque) * $escala * $cuidado, 1);
        $velocidade = round($especie['velocidade_base'] * (1 + 0.03 * ($nivel - 1)) * (1 + $bonusPassivo['velocidade']) * $cuidado, 1);

        return [
            'id'          => $lado . $posicao,
            'lado'        => $lado,
            'posicao'     => $posicao,
            'id_criatura' => $opcoes['id_criatura'] ?? null,
            'nome'        => $opcoes['apelido'] ?? $forma['nome'],
            'especie'     => $forma['nome'],
            'id_especie'  => (int)$especie['id_especie'],
            'modelo'      => $forma['modelo'],
            'nivel'       => $nivel,
            'vida_max'    => $vida,
            'vida'        => $vida,
            'ataque'      => $ataque,
            'velocidade'  => $velocidade,
            'escudo'      => 0,
            'provocando'  => 0,
            'veneno'      => null,
            'recargas'    => [],
            'habilidades' => $ativas,
            'combo'       => [
                'nome'      => $especie['combo_nome'],
                'descricao' => $especie['combo_descricao'],
                'gatilho'   => $especie['combo_gatilho'],
                'parceiro'  => $especie['combo_parceiro'] !== null ? (int)$especie['combo_parceiro'] : null,
                'tipo'      => $especie['combo_tipo'],
                'mult'      => round((float)$especie['combo_mult'] + $bonusDoCombo, 2),
            ],
        ];
    }

    public static function atributos(array $especie, array $habilidades, int $nivel): array
    {
        $unidade = self::montar('a', 0, $especie, $habilidades, ['nivel' => $nivel]);
        return ['vida' => $unidade['vida_max'], 'ataque' => $unidade['ataque'], 'velocidade' => $unidade['velocidade'], 'combo_mult' => $unidade['combo']['mult']];
    }
}
