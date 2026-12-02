<?php
class Criatura
{
    const NIVEL_MAXIMO = 5;
    const TAMANHO_DO_TIME = 3;
    const LIMITE_DE_CRIATURAS = 30;

    public static function experienciaParaSubir(int $nivel): int
    {
        return $nivel * 30;
    }

    // Cria a criatura já com a habilidade de assinatura (ramo 0) liberada
    public static function criar(int $idUsuario, array $especie, string $apelido, bool $noTime, int $ordemNoTime): int
    {
        Conexao::executar(
            'INSERT INTO criaturas (id_usuario, id_especie, apelido, no_time, ordem_time) VALUES (?, ?, ?, ?, ?)',
            [$idUsuario, $especie['id_especie'], $apelido, (int)$noTime, $ordemNoTime]
        );
        $idCriatura = Conexao::ultimoId();
        Conexao::executar(
            'INSERT INTO criatura_habilidades (id_criatura, id_habilidade) SELECT ?, id_habilidade FROM habilidades WHERE id_especie = ? AND ramo = 0',
            [$idCriatura, $especie['id_especie']]
        );
        return $idCriatura;
    }

    public static function buscarDoUsuario(int $idCriatura, int $idUsuario): ?array
    {
        return Conexao::buscarUm('SELECT * FROM criaturas WHERE id_criatura = ? AND id_usuario = ?', [$idCriatura, $idUsuario]);
    }

    // Criaturas do usuário com a espécie e as habilidades liberadas de cada uma
    public static function carregarDoUsuario(int $idUsuario, bool $somenteTime = false): array
    {
        $sql = 'SELECT * FROM criaturas WHERE id_usuario = ?' . ($somenteTime ? ' AND no_time = 1' : '') . ' ORDER BY no_time DESC, ordem_time, id_criatura';
        $criaturas = Conexao::buscarTodos($sql, [$idUsuario]);
        if (!$criaturas) {
            return [];
        }

        $especiesPorId = Especie::todasPorId();
        $habilidadesPorEspecie = Habilidade::todasPorEspecie();
        $idsDasCriaturas = array_column($criaturas, 'id_criatura');
        $liberadasPorCriatura = [];
        $linhas = Conexao::buscarTodos('SELECT id_criatura, id_habilidade FROM criatura_habilidades WHERE id_criatura IN (' . Conexao::marcadores($idsDasCriaturas) . ')', $idsDasCriaturas);
        foreach ($linhas as $linha) {
            $liberadasPorCriatura[(int)$linha['id_criatura']][] = (int)$linha['id_habilidade'];
        }

        foreach ($criaturas as &$criatura) {
            $idsLiberados = $liberadasPorCriatura[(int)$criatura['id_criatura']] ?? [];
            $criatura['especie'] = $especiesPorId[(int)$criatura['id_especie']];
            $criatura['habilidades'] = array_values(array_filter(
                $habilidadesPorEspecie[(int)$criatura['id_especie']] ?? [],
                fn($habilidade) => in_array((int)$habilidade['id_habilidade'], $idsLiberados, true)
            ));
        }
        return $criaturas;
    }

    public static function listarParaCliente(int $idUsuario): array
    {
        return array_map([self::class, 'formatarParaCliente'], self::carregarDoUsuario($idUsuario));
    }

    public static function detalharParaCliente(int $idCriatura, int $idUsuario): ?array
    {
        foreach (self::carregarDoUsuario($idUsuario) as $criatura) {
            if ((int)$criatura['id_criatura'] === $idCriatura) {
                $detalhe = self::formatarParaCliente($criatura);
                $detalhe['arvore'] = Habilidade::daEspecie((int)$criatura['id_especie']);
                return $detalhe;
            }
        }
        return null;
    }

    private static function formatarParaCliente(array $criatura): array
    {
        $especie = $criatura['especie'];
        $nivel = (int)$criatura['nivel'];
        return [
            'id_criatura'           => (int)$criatura['id_criatura'],
            'apelido'               => $criatura['apelido'],
            'nivel'                 => $nivel,
            'xp'                    => (int)$criatura['xp'],
            'xp_proximo'            => $nivel >= self::NIVEL_MAXIMO ? null : self::experienciaParaSubir($nivel),
            'pontos'                => (int)$criatura['pontos'],
            'fome'                  => (int)$criatura['fome'],
            'energia'               => (int)$criatura['energia'],
            'buff_ataque'           => (float)$criatura['buff_ataque'],
            'no_time'               => (int)$criatura['no_time'] === 1,
            'ordem_time'            => (int)$criatura['ordem_time'],
            'forma'                 => Unidade::formaAtual($especie, $criatura['habilidades']),
            'habilidades_liberadas' => array_map('intval', array_column($criatura['habilidades'], 'id_habilidade')),
            'atributos'             => Unidade::atributos($especie, $criatura['habilidades'], $nivel),
            'especie'               => [
                'id_especie'      => (int)$especie['id_especie'],
                'nome'            => $especie['nome'],
                'slug'            => $especie['slug'],
                'papel'           => $especie['papel'],
                'combo_nome'      => $especie['combo_nome'],
                'combo_descricao' => $especie['combo_descricao'],
                'formas'          => [
                    1 => ['nome' => $especie['forma1_nome'], 'modelo' => $especie['slug'] . '-' . $especie['forma1_slug']],
                    2 => ['nome' => $especie['forma2_nome'], 'modelo' => $especie['slug'] . '-' . $especie['forma2_slug']],
                ],
            ],
        ];
    }

    // Fome e energia (só valem nas arenas): de 0.7 (esgotada) a 1.0 (bem cuidada)
    public static function fatorDeCuidado(array $criatura): float
    {
        return 0.7 + 0.3 * (((int)$criatura['fome'] + (int)$criatura['energia']) / 200);
    }

    // Libera uma habilidade da árvore. Os ramos 1 e 2 são excludentes.
    public static function evoluir(int $idCriatura, int $idUsuario, int $idHabilidade): void
    {
        Conexao::emTransacao(function () use ($idCriatura, $idUsuario, $idHabilidade) {
            $criatura = Conexao::buscarUm('SELECT * FROM criaturas WHERE id_criatura = ? AND id_usuario = ? FOR UPDATE', [$idCriatura, $idUsuario]);
            if (!$criatura) {
                throw ValidacaoException::com('Criatura não encontrada.');
            }
            $habilidade = Conexao::buscarUm('SELECT * FROM habilidades WHERE id_habilidade = ? AND id_especie = ?', [$idHabilidade, $criatura['id_especie']]);
            if (!$habilidade || (int)$habilidade['ramo'] === 0) {
                throw ValidacaoException::com('Habilidade inválida para esta criatura.');
            }

            $liberadas = Conexao::buscarTodos(
                'SELECT h.id_habilidade, h.ramo FROM criatura_habilidades ch JOIN habilidades h USING (id_habilidade) WHERE ch.id_criatura = ?',
                [$idCriatura]
            );
            $idsLiberados = array_map('intval', array_column($liberadas, 'id_habilidade'));
            $ramosUsados = array_unique(array_filter(array_map('intval', array_column($liberadas, 'ramo'))));

            if (in_array($idHabilidade, $idsLiberados, true)) {
                throw ValidacaoException::com('Essa habilidade já foi liberada.');
            }
            if ($habilidade['id_requisito'] !== null && !in_array((int)$habilidade['id_requisito'], $idsLiberados, true)) {
                throw ValidacaoException::com('Libere a habilidade anterior do ramo primeiro.');
            }
            if ($ramosUsados && !in_array((int)$habilidade['ramo'], $ramosUsados, true)) {
                throw ValidacaoException::com('Esta criatura já escolheu o outro ramo de evolução.');
            }
            if ((int)$criatura['pontos'] < (int)$habilidade['custo_pontos']) {
                throw ValidacaoException::com('Pontos insuficientes. Suba de nível para ganhar mais.');
            }

            Conexao::executar('UPDATE criaturas SET pontos = pontos - ? WHERE id_criatura = ?', [$habilidade['custo_pontos'], $idCriatura]);
            Conexao::executar('INSERT INTO criatura_habilidades (id_criatura, id_habilidade) VALUES (?, ?)', [$idCriatura, $idHabilidade]);
        });
    }

    // Soma experiência e sobe de nível (1 ponto de evolução por nível). Use dentro de uma transação.
    public static function ganharExperiencia(int $idCriatura, int $experiencia): int
    {
        $criatura = Conexao::buscarUm('SELECT nivel, xp, pontos FROM criaturas WHERE id_criatura = ? FOR UPDATE', [$idCriatura]);
        $nivel = (int)$criatura['nivel'];
        $experienciaAcumulada = (int)$criatura['xp'] + $experiencia;
        $pontos = (int)$criatura['pontos'];
        $niveisGanhos = 0;

        while ($nivel < self::NIVEL_MAXIMO && $experienciaAcumulada >= self::experienciaParaSubir($nivel)) {
            $experienciaAcumulada -= self::experienciaParaSubir($nivel);
            $nivel++;
            $pontos++;
            $niveisGanhos++;
        }
        if ($nivel >= self::NIVEL_MAXIMO) {
            $experienciaAcumulada = 0;
        }
        Conexao::executar('UPDATE criaturas SET nivel = ?, xp = ?, pontos = ? WHERE id_criatura = ?', [$nivel, $experienciaAcumulada, $pontos, $idCriatura]);
        return $niveisGanhos;
    }

    // Define quem vai para o time, na ordem recebida. O resto fica na reserva.
    public static function definirTime(int $idUsuario, array $idsDasCriaturas): void
    {
        $idsDasCriaturas = array_values(array_unique(array_map('intval', $idsDasCriaturas)));
        if (count($idsDasCriaturas) < 1 || count($idsDasCriaturas) > self::TAMANHO_DO_TIME) {
            throw ValidacaoException::com('Escolha de 1 a ' . self::TAMANHO_DO_TIME . ' criaturas para o time.');
        }
        $quantasSaoDoUsuario = (int)Conexao::executar(
            'SELECT COUNT(*) FROM criaturas WHERE id_usuario = ? AND id_criatura IN (' . Conexao::marcadores($idsDasCriaturas) . ')',
            [$idUsuario, ...$idsDasCriaturas]
        )->fetchColumn();
        if ($quantasSaoDoUsuario !== count($idsDasCriaturas)) {
            throw ValidacaoException::com('Alguma criatura não pertence a você.');
        }

        Conexao::emTransacao(function () use ($idUsuario, $idsDasCriaturas) {
            Conexao::executar('UPDATE criaturas SET no_time = 0, ordem_time = 0 WHERE id_usuario = ?', [$idUsuario]);
            foreach ($idsDasCriaturas as $ordem => $idCriatura) {
                Conexao::executar('UPDATE criaturas SET no_time = 1, ordem_time = ? WHERE id_criatura = ? AND id_usuario = ?', [$ordem, $idCriatura, $idUsuario]);
            }
        });
    }

    public static function adotar(int $idUsuario, int $idEspecie, ?string $apelido): int
    {
        $especie = Especie::buscarPorId($idEspecie);
        if (!$especie) {
            throw ValidacaoException::com('Espécie inválida.');
        }
        return Conexao::emTransacao(function () use ($idUsuario, $especie, $apelido) {
            $moedas = (int)Conexao::executar('SELECT moedas FROM usuarios WHERE id_usuario = ? FOR UPDATE', [$idUsuario])->fetchColumn();
            if ($moedas < (int)$especie['preco_adocao']) {
                throw ValidacaoException::com('Moedas insuficientes para adotar.');
            }
            $quantidade = (int)Conexao::executar('SELECT COUNT(*) FROM criaturas WHERE id_usuario = ?', [$idUsuario])->fetchColumn();
            if ($quantidade >= self::LIMITE_DE_CRIATURAS) {
                throw ValidacaoException::com('Você atingiu o limite de ' . self::LIMITE_DE_CRIATURAS . ' criaturas.');
            }
            Usuario::adicionarMoedas($idUsuario, -(int)$especie['preco_adocao']);
            return self::criar($idUsuario, $especie, $apelido ?: $especie['nome'], false, 0);
        });
    }

    public static function renomear(int $idCriatura, int $idUsuario, string $apelido): void
    {
        Conexao::executar('UPDATE criaturas SET apelido = ? WHERE id_criatura = ? AND id_usuario = ?', [$apelido, $idCriatura, $idUsuario]);
    }

    // Usa um item do estoque numa criatura (fome, energia e bônus de ataque)
    public static function usarItem(int $idCriatura, int $idUsuario, int $idItem): void
    {
        $criatura = self::buscarDoUsuario($idCriatura, $idUsuario);
        $item = Item::buscarPorId($idItem);
        if (!$criatura || !$item) {
            throw ValidacaoException::com('Criatura ou item não encontrado.');
        }
        $novaFome = min(100, (int)$criatura['fome'] + (int)$item['efeito_fome']);
        $novaEnergia = min(100, (int)$criatura['energia'] + (int)$item['efeito_energia']);
        $novoBonus = max((float)$criatura['buff_ataque'], (float)$item['buff_ataque']);
        $nadaMuda = $novaFome === (int)$criatura['fome'] && $novaEnergia === (int)$criatura['energia'] && $novoBonus === (float)$criatura['buff_ataque'];
        if ($nadaMuda) {
            throw ValidacaoException::com($criatura['apelido'] . ' não precisa disso agora.');
        }

        Conexao::emTransacao(function () use ($idCriatura, $idUsuario, $idItem, $novaFome, $novaEnergia, $novoBonus) {
            if (!Pedido::consumirDoEstoque($idUsuario, $idItem)) {
                throw ValidacaoException::com('Você não tem esse item. Compre mais na loja.');
            }
            Conexao::executar('UPDATE criaturas SET fome = ?, energia = ?, buff_ataque = ? WHERE id_criatura = ?', [$novaFome, $novaEnergia, $novoBonus, $idCriatura]);
        });
    }
}
