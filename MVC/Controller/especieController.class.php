<?php
require __DIR__ . '/Base/bootstrap.php';

class EspecieController extends CadastroController
{
    protected function classeDoModelo(): string
    {
        return 'Especie';
    }

    protected function regrasDeValidacao(): array
    {
        return [
            'nome' => 'obrigatorio|texto:2:40', 'slug' => 'obrigatorio|slug', 'descricao' => 'obrigatorio|texto:5:400',
            'papel' => 'obrigatorio|opcoes:burst,tank,suporte,assassino,controle', 'cor' => 'obrigatorio|cor', 'imagem' => 'obrigatorio|imagem',
            'vida_base' => 'obrigatorio|inteiro:10:500', 'ataque_base' => 'obrigatorio|inteiro:1:100', 'velocidade_base' => 'obrigatorio|inteiro:1:50',
            'preco_adocao' => 'obrigatorio|inteiro:0:9999', 'combo_nome' => 'obrigatorio|texto:2:60', 'combo_descricao' => 'obrigatorio|texto:5:240',
            'combo_gatilho' => 'obrigatorio|opcoes:aliado_agiu,alvo_ferido', 'combo_parceiro' => 'inteiro:1',
            'combo_tipo' => 'obrigatorio|opcoes:area,amplifica', 'combo_mult' => 'obrigatorio|decimal:0.1:5',
            'forma1_nome' => 'obrigatorio|texto:2:40', 'forma1_slug' => 'obrigatorio|slug',
            'forma2_nome' => 'obrigatorio|texto:2:40', 'forma2_slug' => 'obrigatorio|slug',
        ];
    }
}

(new EspecieController())->executar(Requisicao::comando());
