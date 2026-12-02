<?php
require __DIR__ . '/Base/bootstrap.php';

// Últimas linhas do log (só admin), para a tela de logs.
Sessao::exigirAdmin();
Resposta::sucesso(['linhas' => Log::ultimasLinhas(200)]);
