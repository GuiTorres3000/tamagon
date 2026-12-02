<?php
require __DIR__ . '/Base/bootstrap.php';

class ItemController extends CadastroController
{
    protected function classeDoModelo(): string
    {
        return 'Item';
    }

    protected function regrasDeValidacao(): array
    {
        return [
            'nome' => 'obrigatorio|texto:2:40', 'descricao' => 'obrigatorio|texto:5:240', 'tipo' => 'obrigatorio|opcoes:comida,descanso',
            'icone' => 'obrigatorio|texto:1:8', 'efeito_fome' => 'obrigatorio|inteiro:0:100', 'efeito_energia' => 'obrigatorio|inteiro:0:100',
            'buff_ataque' => 'obrigatorio|decimal:0:0.5', 'preco' => 'obrigatorio|inteiro:1:9999',
        ];
    }
}

(new ItemController())->executar(Requisicao::comando());
