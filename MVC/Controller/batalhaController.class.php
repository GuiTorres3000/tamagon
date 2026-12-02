<?php
require __DIR__ . '/Base/bootstrap.php';

class BatalhaController
{
    public function executar(string $comando): void
    {
        $idDoUsuario = Sessao::exigirLogin();
        try {
            match ($comando) {
                'arenas'                    => $this->arenas($idDoUsuario),
                'atual'                     => Resposta::sucesso(['batalha' => Batalha::batalhaAtual($idDoUsuario)]),
                'iniciarNaArena'            => $this->iniciarNaArena($idDoUsuario),
                'iniciarContraDesconhecido' => $this->iniciarContraDesconhecido($idDoUsuario),
                'iniciarContraAmigo'        => $this->iniciarContraAmigo($idDoUsuario),
                'jogarTurno'                => $this->jogarTurno($idDoUsuario),
                default                     => Resposta::erro(404, 'Comando inexistente.'),
            };
        } catch (LogicException $erro) {
            Resposta::erro(409, $erro->getMessage());
        }
    }

    private function arenas(int $idDoUsuario): void
    {
        $arenaMaxima = (int)Usuario::buscarPorId($idDoUsuario)['arena_max'];
        $arenas = [];
        foreach (Arenas::LISTA as $numero => $arena) {
            $arenas[] = [
                'numero' => $numero, 'nome' => $arena['nome'], 'treinador' => $arena['treinador'], 'mapa' => $arena['mapa'],
                'especies' => array_values(array_unique(array_column($arena['unidades'], 0))),
                'liberada' => $numero <= $arenaMaxima + 1, 'vencida' => $numero <= $arenaMaxima, 'recompensa' => Arenas::recompensa($numero),
            ];
        }
        Resposta::sucesso(['arenas' => $arenas]);
    }

    private function iniciarNaArena(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['arena' => 'obrigatorio|inteiro:1:' . Arenas::quantidade()]);
        Resposta::sucesso(['batalha' => Batalha::iniciarNaArena($idDoUsuario, $dados['arena'])]);
    }

    private function iniciarContraDesconhecido(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        Resposta::sucesso(['batalha' => Batalha::iniciarContraDesconhecido($idDoUsuario)]);
    }

    private function iniciarContraAmigo(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['codigo' => 'obrigatorio|codigo']);
        Resposta::sucesso(['batalha' => Batalha::iniciarContraAmigo($idDoUsuario, $dados['codigo'])]);
    }

    // Só repassa ordens das criaturas do jogador (a0, a1, a2). O Motor valida cada uma.
    private function jogarTurno(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $ordensRecebidas = Requisicao::dados()['ordens'] ?? [];
        $ordens = [];
        foreach (is_array($ordensRecebidas) ? $ordensRecebidas : [] as $idDaUnidade => $ordem) {
            if (preg_match('/^a[0-' . (Criatura::TAMANHO_DO_TIME - 1) . ']$/', (string)$idDaUnidade) && is_array($ordem)) {
                $ordens[$idDaUnidade] = ['acao' => (string)($ordem['acao'] ?? 'basico'), 'alvo' => isset($ordem['alvo']) ? (string)$ordem['alvo'] : null];
            }
        }
        Resposta::sucesso(['batalha' => Batalha::jogarTurno($idDoUsuario, $ordens)]);
    }
}

(new BatalhaController())->executar(Requisicao::comando());
