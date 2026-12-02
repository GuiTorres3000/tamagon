<?php
class Item
{
    use Crud;

    const TABELA = 'itens';
    const CHAVE_PRIMARIA = 'id_item';
    const COLUNAS = ['nome', 'descricao', 'tipo', 'icone', 'efeito_fome', 'efeito_energia', 'buff_ataque', 'preco'];
}
