<?php
// Motor de batalha PURO e determinístico: não lê banco, sessão nem relógio.
// resolverTurno(estado, ordens do jogador) devolve o novo estado. O sorteio usa uma semente guardada no próprio estado.
class Motor
{
    const TURNOS_MAXIMOS = 20;
    const DURACAO_DO_VENENO = 3;
    const DURACAO_DA_PROVOCACAO = 2;

    // ---------- sorteio (xorshift de 32 bits) ----------
    public static function sortear(array &$estado): float
    {
        $numero = $estado['semente'] ?: 2463534242;
        $numero ^= ($numero << 13) & 0xFFFFFFFF;
        $numero ^= ($numero >> 17);
        $numero ^= ($numero << 5) & 0xFFFFFFFF;
        $estado['semente'] = $numero & 0xFFFFFFFF;
        return $estado['semente'] / 4294967296;
    }

    public static function novoEstado(array $unidadesDoJogador, array $unidadesDoRival, int $semente, array $informacoes): array
    {
        $unidades = [];
        foreach ([...$unidadesDoJogador, ...$unidadesDoRival] as $unidade) {
            $unidades[$unidade['id']] = $unidade;
        }
        return $informacoes + [
            'turno'      => 0,
            'semente'    => ($semente & 0xFFFFFFFF) ?: 1,
            'unidades'   => $unidades,
            'vencedor'   => null,
            'recompensa' => null,
            'eventos'    => [],
        ];
    }

    // ---------- consultas ----------
    public static function vivas(array $estado, string $lado): array
    {
        $vivas = array_filter($estado['unidades'], fn($unidade) => $unidade['lado'] === $lado && $unidade['vida'] > 0);
        uasort($vivas, fn($primeira, $segunda) => $primeira['posicao'] <=> $segunda['posicao']);
        return $vivas;
    }

    public static function estaPronta(array $unidade, array $habilidade): bool
    {
        return ($unidade['recargas'][$habilidade['id']] ?? 0) <= 0;
    }

    private static function ladoRival(string $lado): string
    {
        return $lado === 'a' ? 'b' : 'a';
    }

    private static function idDoProvocador(array $estado, string $lado): ?string
    {
        foreach (self::vivas($estado, $lado) as $unidade) {
            if ($unidade['provocando'] > 0) {
                return $unidade['id'];
            }
        }
        return null;
    }

    // ---------- validação das ordens (vale igual para jogador e bot) ----------
    private static function validarOrdem(array $estado, array $unidade, ?array $ordem): array
    {
        $acao = $ordem['acao'] ?? 'basico';
        $habilidade = null;
        if ($acao !== 'basico' && $acao !== '') {
            foreach ($unidade['habilidades'] as $possivel) {
                if ((string)$possivel['id'] === (string)$acao) {
                    $habilidade = $possivel;
                }
            }
            if (!$habilidade) {
                throw new InvalidArgumentException($unidade['nome'] . ' não conhece essa habilidade.');
            }
            if (!self::estaPronta($unidade, $habilidade)) {
                throw new InvalidArgumentException($habilidade['nome'] . ' ainda está recarregando.');
            }
        }

        $tipoDeAlvo = $habilidade['alvo'] ?? 'inimigo';
        $idDoAlvo = null;
        if ($tipoDeAlvo === 'inimigo' || $tipoDeAlvo === 'aliado') {
            $candidatas = self::vivas($estado, $tipoDeAlvo === 'inimigo' ? self::ladoRival($unidade['lado']) : $unidade['lado']);
            $alvoPedido = $ordem['alvo'] ?? null;
            if ($alvoPedido !== null && $alvoPedido !== '' && !isset($candidatas[$alvoPedido])) {
                throw new InvalidArgumentException('Alvo inválido para ' . $unidade['nome'] . '.');
            }
            $idDoAlvo = ($alvoPedido !== null && $alvoPedido !== '') ? $alvoPedido : array_key_first($candidatas);
        }
        return ['id_unidade' => $unidade['id'], 'habilidade' => $habilidade, 'alvo' => $idDoAlvo];
    }

    // ---------- turno ----------
    public static function resolverTurno(array $estado, array $ordensDoJogador, ?array $ordensDoRival = null): array
    {
        if ($estado['vencedor'] !== null) {
            throw new LogicException('A batalha já terminou.');
        }
        $estado['turno']++;
        $estado['eventos'] = [];
        $ordensDoRival ??= Bot::decidir($estado, 'b');

        $ordens = [];
        foreach (self::vivas($estado, 'a') as $unidade) {
            $ordens[] = self::validarOrdem($estado, $unidade, $ordensDoJogador[$unidade['id']] ?? null);
        }
        foreach (self::vivas($estado, 'b') as $unidade) {
            $ordens[] = self::validarOrdem($estado, $unidade, $ordensDoRival[$unidade['id']] ?? null);
        }

        // Mais rápida age primeiro; empate: jogador antes, depois a posição
        usort($ordens, function ($primeira, $segunda) use ($estado) {
            $unidadeA = $estado['unidades'][$primeira['id_unidade']];
            $unidadeB = $estado['unidades'][$segunda['id_unidade']];
            return [$unidadeB['velocidade'], $unidadeA['lado'], $unidadeA['posicao']] <=> [$unidadeA['velocidade'], $unidadeB['lado'], $unidadeB['posicao']];
        });

        $jaAgiram = [];
        $feridasNesteTurno = [];
        foreach ($ordens as $ordem) {
            if (self::batalhaAcabou($estado)) {
                break;
            }
            $atacante = $estado['unidades'][$ordem['id_unidade']];
            if ($atacante['vida'] <= 0) {
                continue;
            }
            // Se o alvo desmaiou no meio do turno, mira na primeira viva do mesmo lado
            $tipoDeAlvo = $ordem['habilidade']['alvo'] ?? 'inimigo';
            if ($tipoDeAlvo === 'inimigo' || $tipoDeAlvo === 'aliado') {
                $candidatas = self::vivas($estado, $tipoDeAlvo === 'inimigo' ? self::ladoRival($atacante['lado']) : $atacante['lado']);
                if (!$candidatas) {
                    continue;
                }
                if (!isset($candidatas[$ordem['alvo']])) {
                    $ordem['alvo'] = array_key_first($candidatas);
                }
            }
            self::executarOrdem($estado, $ordem, $jaAgiram, $feridasNesteTurno);
            $jaAgiram[$ordem['id_unidade']] = true;
        }

        if (!self::batalhaAcabou($estado)) {
            self::fimDoTurno($estado);
        }
        self::definirVencedor($estado);
        return $estado;
    }

    private static function batalhaAcabou(array $estado): bool
    {
        return !self::vivas($estado, 'a') || !self::vivas($estado, 'b');
    }

    private static function executarOrdem(array &$estado, array $ordem, array $jaAgiram, array &$feridasNesteTurno): void
    {
        $atacante = $estado['unidades'][$ordem['id_unidade']];
        $habilidade = $ordem['habilidade'];
        $ataqueBasico = $habilidade === null;
        $efeito = $ataqueBasico ? 'dano' : $habilidade['efeito'];
        $tipoDeAlvo = $ataqueBasico ? 'inimigo' : $habilidade['alvo'];
        $potencia = $ataqueBasico ? 1.0 : $habilidade['valor'];
        $idDoAlvo = $ordem['alvo'];

        // Provocação: ataque em alvo único vai para quem está provocando
        if ($tipoDeAlvo === 'inimigo') {
            $idDoAlvo = self::idDoProvocador($estado, self::ladoRival($atacante['lado'])) ?? $idDoAlvo;
        }

        // Combo: só na habilidade de assinatura
        $comboAtivado = null;
        if (!$ataqueBasico && $habilidade['assinatura']) {
            $combo = $atacante['combo'];
            $parceiraJaAgiu = false;
            foreach (self::vivas($estado, $atacante['lado']) as $aliada) {
                if ($aliada['id'] !== $atacante['id'] && $aliada['id_especie'] === $combo['parceiro'] && isset($jaAgiram[$aliada['id']])) {
                    $parceiraJaAgiu = true;
                }
            }
            $alvoJaFerido = $idDoAlvo !== null && isset($feridasNesteTurno[$idDoAlvo]);
            if (($combo['gatilho'] === 'aliado_agiu' && $parceiraJaAgiu) || ($combo['gatilho'] === 'alvo_ferido' && $alvoJaFerido)) {
                $comboAtivado = $combo['nome'];
                $potencia *= $combo['mult'];
                if ($combo['tipo'] === 'area') {
                    $tipoDeAlvo = $tipoDeAlvo === 'inimigo' ? 'todos_inimigos' : ($tipoDeAlvo === 'aliado' ? 'todos_aliados' : $tipoDeAlvo);
                }
            }
        }

        $idsDosAlvos = match ($tipoDeAlvo) {
            'todos_inimigos' => array_keys(self::vivas($estado, self::ladoRival($atacante['lado']))),
            'todos_aliados'  => array_keys(self::vivas($estado, $atacante['lado'])),
            'si'             => [$atacante['id']],
            default          => $idDoAlvo !== null ? [$idDoAlvo] : [],
        };

        $resultados = [];
        foreach ($idsDosAlvos as $idAtingido) {
            $alvo = &$estado['unidades'][$idAtingido];
            $valor = max(1, (int)round($atacante['ataque'] * $potencia));
            switch ($efeito) {
                case 'dano':
                    $dano = max(1, (int)round($atacante['ataque'] * $potencia * (0.9 + 0.2 * self::sortear($estado))));
                    $resultados[] = self::aplicarDano($alvo, $dano);
                    $feridasNesteTurno[$idAtingido] = true;
                    break;
                case 'cura':
                    $vidaAntes = $alvo['vida'];
                    $alvo['vida'] = min($alvo['vida_max'], $alvo['vida'] + $valor);
                    $resultados[] = self::resultado($alvo, $alvo['vida'] - $vidaAntes, 'cura');
                    break;
                case 'escudo':
                    $alvo['escudo'] += $valor;
                    $resultados[] = self::resultado($alvo, $valor, 'escudo');
                    break;
                case 'provocar':
                    $alvo['escudo'] += $valor;
                    $alvo['provocando'] = self::DURACAO_DA_PROVOCACAO;
                    $resultados[] = self::resultado($alvo, $valor, 'provocar');
                    break;
                case 'veneno':
                    $alvo['veneno'] = ['dano' => $valor, 'turnos' => self::DURACAO_DO_VENENO];
                    $resultados[] = self::resultado($alvo, 0, 'veneno');
                    break;
            }
            unset($alvo);
        }

        if (!$ataqueBasico) {
            // +1 porque o contador cai no fim deste mesmo turno: recarga 1 = fica 1 turno indisponível
            $estado['unidades'][$atacante['id']]['recargas'][$habilidade['id']] = $habilidade['recarga'] + 1;
        }
        $estado['eventos'][] = [
            'ator'       => $atacante['id'],
            'texto'      => $atacante['nome'] . ($ataqueBasico ? ' ataca' : ' usa ' . $habilidade['nome']),
            'combo'      => $comboAtivado,
            'resultados' => $resultados,
        ];
    }

    private static function resultado(array $alvo, int $variacao, string $efeito): array
    {
        return ['alvo' => $alvo['id'], 'variacao' => $variacao, 'vida' => $alvo['vida'], 'escudo' => $alvo['escudo'], 'efeito' => $efeito, 'desmaiou' => $alvo['vida'] <= 0];
    }

    // O escudo absorve o dano primeiro
    private static function aplicarDano(array &$alvo, int $dano): array
    {
        $absorvido = min($alvo['escudo'], $dano);
        $alvo['escudo'] -= $absorvido;
        $alvo['vida'] = max(0, $alvo['vida'] - ($dano - $absorvido));
        if ($alvo['vida'] <= 0) {
            self::limparEfeitos($alvo);
        }
        return self::resultado($alvo, -$dano, 'dano');
    }

    private static function limparEfeitos(array &$unidade): void
    {
        $unidade['provocando'] = 0;
        $unidade['escudo'] = 0;
        $unidade['veneno'] = null;
    }

    private static function fimDoTurno(array &$estado): void
    {
        // Veneno: ignora o escudo
        $resultados = [];
        foreach ($estado['unidades'] as &$unidade) {
            if ($unidade['vida'] > 0 && $unidade['veneno']) {
                $dano = $unidade['veneno']['dano'];
                $unidade['vida'] = max(0, $unidade['vida'] - $dano);
                $unidade['veneno']['turnos']--;
                $resultados[] = self::resultado($unidade, -$dano, 'veneno_tick');
                if ($unidade['vida'] <= 0) {
                    self::limparEfeitos($unidade);
                } elseif ($unidade['veneno']['turnos'] <= 0) {
                    $unidade['veneno'] = null;
                }
            }
        }
        unset($unidade);
        if ($resultados) {
            $estado['eventos'][] = ['ator' => null, 'texto' => 'A tontura age', 'combo' => null, 'resultados' => $resultados];
        }

        foreach ($estado['unidades'] as &$unidade) {
            foreach ($unidade['recargas'] as $idHabilidade => $turnosRestantes) {
                $unidade['recargas'][$idHabilidade] = max(0, $turnosRestantes - 1);
            }
            $unidade['provocando'] = max(0, $unidade['provocando'] - 1);
        }
        unset($unidade);
    }

    private static function definirVencedor(array &$estado): void
    {
        $jogadorVivo = (bool)self::vivas($estado, 'a');
        $rivalVivo = (bool)self::vivas($estado, 'b');
        if (!$jogadorVivo && !$rivalVivo) {
            $estado['vencedor'] = 'empate';
        } elseif (!$rivalVivo) {
            $estado['vencedor'] = 'a';
        } elseif (!$jogadorVivo) {
            $estado['vencedor'] = 'b';
        } elseif ($estado['turno'] >= self::TURNOS_MAXIMOS) {
            // Limite de turnos: vence quem tem mais vida restante, em proporção
            $vidaDoJogador = self::proporcaoDeVida($estado, 'a');
            $vidaDoRival = self::proporcaoDeVida($estado, 'b');
            $estado['vencedor'] = $vidaDoJogador > $vidaDoRival ? 'a' : ($vidaDoRival > $vidaDoJogador ? 'b' : 'empate');
        }
    }

    private static function proporcaoDeVida(array $estado, string $lado): float
    {
        $doLado = array_filter($estado['unidades'], fn($unidade) => $unidade['lado'] === $lado);
        $maximo = array_sum(array_column($doLado, 'vida_max'));
        return $maximo > 0 ? array_sum(array_column($doLado, 'vida')) / $maximo : 0;
    }
}
