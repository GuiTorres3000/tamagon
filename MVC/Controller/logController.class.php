<?php
require __DIR__ . '/Base/bootstrap.php';

Sessao::exigirAdmin();
Resposta::sucesso(['linhas' => Log::ultimasLinhas(200)]);
