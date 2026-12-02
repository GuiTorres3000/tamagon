<?php
// Liga o Motor (puro) ao mundo: monta os times do banco, guarda a batalha na sessão
// e aplica recompensa e cansaço uma única vez no fim.
class Batalha
{
    const CANSACO_FOME = 12;
    const CANSACO_ENERGIA = 18;

    // ---------- início ----------
    public static function iniciarNaArena(int $idUsuario, int $numeroDaArena): array
    {
        if (!isset(Arenas::LISTA[$numeroDaArena])) {
            throw ValidacaoException::com('Arena inexistente.');
        }
        if ($numeroDaArena > (int)Usuario::buscarPorId($idUsuario)['arena_max'] + 1) {
            throw ValidacaoException::com('Vença a arena anterior para liberar esta.');
        }
        $arena = Arenas::LISTA[$numeroDaArena];
        return self::comecar($idUsuario, self::timeDoUsuario($idUsuario, 'a', true), Arenas::unidadesDoTreinador($numeroDaArena), [
            'modo' => 'arena', 'arena' => $numeroDaArena, 'mapa' => $arena['mapa'], 'cuidado_conta' => true,
            'rival' => ['nome' => $arena['treinador'], 'local' => $arena['nome']],
        ]);
    }

    public static function iniciarContraDesconhecido(int $idUsuario): array
    {
        $meuTime = self::timeDoUsuario($idUsuario, 'a', false);
        $outroJogador = Usuario::sortearOutroJogadorComTime($idUsuario);
        if ($outroJogador) {
            $timeRival = self::timeDoUsuario((int)$outroJogador['id_usuario'], 'b', false);
            $rival = ['nome' => $outroJogador['nome'], 'local' => 'Time de outra pessoa'];
        } else {
            $nivelMedio = (int)round(array_sum(array_column($meuTime, 'nivel')) / count($meuTime));
            $timeRival = Arenas::unidadesDoVisitante($nivelMedio, random_int(1, PHP_INT_MAX));
            $rival = ['nome' => 'Visitante', 'local' => 'Ninguém online agora'];
        }
        return self::comecar($idUsuario, $meuTime, $timeRival, ['modo' => 'desconhecido', 'arena' => null, 'mapa' => 'campo', 'cuidado_conta' => false, 'rival' => $rival]);
    }

    public static function iniciarContraAmigo(int $idUsuario, string $codigoDoTime): array
    {
        $amigo = Usuario::buscarPorCodigoDoTime($codigoDoTime);
        if (!$amigo || (int)$amigo['id_usuario'] === $idUsuario) {
            throw ValidacaoException::com('Código de time não encontrado.', 'codigo');
        }
        return self::comecar($idUsuario, self::timeDoUsuario($idUsuario, 'a', false), self::timeDoUsuario((int)$amigo['id_usuario'], 'b', false), [
            'modo' => 'amigo', 'arena' => null, 'mapa' => 'campo', 'cuidado_conta' => false,
            'rival' => ['nome' => $amigo['nome'], 'local' => 'Time de amigo'],
        ]);
    }

    // Fome, energia e bônus de comida só contam nas arenas. Contra pessoas, todos lutam descansados.
    private static function timeDoUsuario(int $idUsuario, string $lado, bool $cuidadoConta): array
    {
        $criaturas = Criatura::carregarDoUsuario($idUsuario, true);
        if (!$criaturas) {
            throw ValidacaoException::com($lado === 'a' ? 'Monte um time com pelo menos 1 criatura.' : 'Esse jogador ainda não montou um time.');
        }
        $unidades = [];
        foreach (array_slice($criaturas, 0, Criatura::TAMANHO_DO_TIME) as $posicao => $criatura) {
            $unidades[] = Unidade::montar($lado, $posicao, $criatura['especie'], $criatura['habilidades'], [
                'nivel'        => (int)$criatura['nivel'],
                'apelido'      => $criatura['apelido'],
                'id_criatura'  => $lado === 'a' ? (int)$criatura['id_criatura'] : null,
                'cuidado'      => $cuidadoConta ? Criatura::fatorDeCuidado($criatura) : 1.0,
                'bonus_ataque' => $cuidadoConta ? (float)$criatura['buff_ataque'] : 0.0,
            ]);
        }
        return $unidades;
    }

    private static function comecar(int $idUsuario, array $meuTime, array $timeRival, array $informacoes): array
    {
        $estado = Motor::novoEstado($meuTime, $timeRival, random_int(1, 2147483646), $informacoes + ['id_usuario' => $idUsuario]);
        $_SESSION['batalha'] = $estado;
        Log::registrar('batalha iniciada: ' . $informacoes['modo'] . ($informacoes['arena'] ? ' ' . $informacoes['arena'] : ''));
        return self::paraOCliente($estado);
    }

    // ---------- turno ----------
    public static function jogarTurno(int $idUsuario, array $ordens): array
    {
        $estado = self::batalhaDaSessao($idUsuario);
        if ($estado === null) {
            throw new LogicException('Nenhuma batalha em andamento.');
        }
        try {
            $estado = Motor::resolverTurno($estado, $ordens);
        } catch (InvalidArgumentException $erro) {
            throw ValidacaoException::com($erro->getMessage(), 'ordens');
        }
        if ($estado['vencedor'] !== null && $estado['recompensa'] === null) {
            $estado['recompensa'] = self::aplicarResultado($estado, $idUsuario);
            Log::registrar("batalha terminou: vencedor {$estado['vencedor']} em {$estado['turno']} turnos");
        }
        $_SESSION['batalha'] = $estado;
        return self::paraOCliente($estado);
    }

    public static function batalhaAtual(int $idUsuario): ?array
    {
        $estado = self::batalhaDaSessao($idUsuario);
        return $estado ? self::paraOCliente($estado) : null;
    }

    private static function batalhaDaSessao(int $idUsuario): ?array
    {
        $estado = $_SESSION['batalha'] ?? null;
        return ($estado && (int)$estado['id_usuario'] === $idUsuario) ? $estado : null;
    }

    // ---------- fim: moedas, experiência e cansaço, numa transação ----------
    private static function aplicarResultado(array $estado, int $idUsuario): array
    {
        return Conexao::emTransacao(function () use ($estado, $idUsuario) {
            $venceu = $estado['vencedor'] === 'a';
            $arenaMaxima = (int)Conexao::executar('SELECT arena_max FROM usuarios WHERE id_usuario = ? FOR UPDATE', [$idUsuario])->fetchColumn();
            $primeiraVitoria = false;
            $moedas = 0;
            $experiencia = $estado['modo'] === 'arena' ? 8 : 5; // consolação na derrota

            if ($venceu && $estado['modo'] === 'arena') {
                $recompensa = Arenas::recompensa($estado['arena']);
                $primeiraVitoria = $estado['arena'] > $arenaMaxima;
                $moedas = $primeiraVitoria ? $recompensa['moedas'] : intdiv($recompensa['moedas'], 2); // repetir paga metade
                $experiencia = $primeiraVitoria ? $recompensa['xp'] : intdiv($recompensa['xp'], 2);
                if ($primeiraVitoria) {
                    Conexao::executar('UPDATE usuarios SET arena_max = ? WHERE id_usuario = ?', [$estado['arena'], $idUsuario]);
                }
            } elseif ($venceu) {
                $moedas = 10;
                $experiencia = 15;
            }
            if ($moedas > 0) {
                Usuario::adicionarMoedas($idUsuario, $moedas);
            }

            $subiramDeNivel = [];
            foreach ($estado['unidades'] as $unidade) {
                if ($unidade['lado'] !== 'a') {
                    continue;
                }
                if (Criatura::ganharExperiencia($unidade['id_criatura'], $experiencia) > 0) {
                    $subiramDeNivel[] = $unidade['nome'];
                }
                Conexao::executar(
                    'UPDATE criaturas SET fome = GREATEST(CAST(fome AS SIGNED) - ?, 0), energia = GREATEST(CAST(energia AS SIGNED) - ?, 0)'
                    . ($estado['cuidado_conta'] ? ', buff_ataque = 0' : '') . ' WHERE id_criatura = ?',
                    [self::CANSACO_FOME, self::CANSACO_ENERGIA, $unidade['id_criatura']]
                );
            }
            return ['venceu' => $venceu, 'moedas' => $moedas, 'xp' => $experiencia, 'primeira_vitoria' => $primeiraVitoria, 'subiram_de_nivel' => $subiramDeNivel];
        });
    }

    // O que o navegador recebe: sem a semente do sorteio e sem dados internos
    private static function paraOCliente(array $estado): array
    {
        $unidades = [];
        foreach ($estado['unidades'] as $unidade) {
            foreach ($unidade['habilidades'] as &$habilidade) {
                $habilidade['espera'] = (int)($unidade['recargas'][$habilidade['id']] ?? 0);
            }
            unset($habilidade, $unidade['recargas'], $unidade['id_criatura'], $unidade['id_especie']);
            $unidades[] = $unidade;
        }
        return [
            'modo' => $estado['modo'], 'arena' => $estado['arena'], 'mapa' => $estado['mapa'], 'rival' => $estado['rival'],
            'cuidado_conta' => $estado['cuidado_conta'], 'turno' => $estado['turno'], 'turnos_maximos' => Motor::TURNOS_MAXIMOS,
            'vencedor' => $estado['vencedor'], 'recompensa' => $estado['recompensa'], 'unidades' => $unidades, 'eventos' => $estado['eventos'],
        ];
    }
}
