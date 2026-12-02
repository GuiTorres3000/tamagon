<?php
// Simulação de equilíbrio (CLI): o "jogador" usa a mesma IA dos bots, com a progressão esperada.
// Uso: php dev/simular.php [tentativas]
require __DIR__ . '/../MVC/Controller/Base/bootstrap.php';
$n = (int)($argv[1] ?? 300);
$modo = $argv[2] ?? 'bot'; // 'bot' = mesma IA dos bots; 'basico' = só ataque básico (jogador sem estratégia)
$especies = array_values(Especie::todasPorId());
$habs = Habilidade::todasPorEspecie();
// nível esperado ao entrar em cada arena (vencendo 1 vez cada, sem farmar)
$nivelEntrada = [1 => 1, 2 => 2, 3 => 2, 4 => 3, 5 => 3, 6 => 4, 7 => 4, 8 => 5];
$tiersDoNivel = fn($lvl) => [0, 0, 1, 2, 2, 3][$lvl] ?? 3; // pontos = nível-1 (t1=1, t2=1, t3=2)
$tiersDoNivel = function ($lvl) { $p = $lvl - 1; return $p >= 4 ? 3 : ($p >= 2 ? 2 : ($p >= 1 ? 1 : 0)); };

echo "modo do jogador: $modo\n";
printf("%-6s %-22s %-8s %-10s %-8s\n", 'arena', 'nome', 'nivel', 'vitórias', 'turnos');
foreach (Arenas::LISTA as $a => $info) {
    foreach ([false, true] as $bonus) {
        $vit = 0; $tt = 0;
        for ($t = 0; $t < $n; $t++) {
            $seed = 1000 + $t * 7919 + $a;
            $lvl = $nivelEntrada[$a];
            $tiers = $tiersDoNivel($lvl);
            $A = [];
            $time = [];
            for ($k = 0; $k < Criatura::TAMANHO_DO_TIME; $k++) { $time[] = $especies[($t + $k) % count($especies)]; }
            foreach ($time as $i => $esp) {
                $ramo = 1 + (($seed + $i) % 2);
                $A[] = Unidade::montar('a', $i, $esp, Arenas::habilidadesDoTreinador($habs[(int)$esp['id_especie']], $ramo, $tiers),
                    ['nivel' => $lvl, 'apelido' => $esp['nome'], 'bonus_ataque' => $bonus ? 0.10 : 0.0]);
            }
            $e = Motor::novoEstado($A, Arenas::unidadesDoTreinador($a), $seed, ['modo' => 'arena', 'arena' => $a]);
            while ($e['vencedor'] === null) {
                $acoes = $modo === 'basico' ? [] : Bot::decidir($e, 'a');
                $e = Motor::resolverTurno($e, $acoes);
            }
            $vit += $e['vencedor'] === 'a' ? 1 : 0;
            $tt += $e['turno'];
        }
        printf("%-6d %-22s %-8s %-10s %-8.1f\n", $a, $info['nome'], "L$lvl" . ($bonus ? '+buff' : ''), round(100 * $vit / $n) . '%', $tt / $n);
    }
}
