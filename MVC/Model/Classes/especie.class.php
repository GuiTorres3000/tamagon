<?php
class Especie
{
    use Crud;

    const TABELA = 'especies';
    const CHAVE_PRIMARIA = 'id_especie';
    const COLUNAS = ['nome', 'slug', 'descricao', 'papel', 'cor', 'imagem', 'vida_base', 'ataque_base', 'velocidade_base',
        'preco_adocao', 'combo_nome', 'combo_descricao', 'combo_gatilho', 'combo_parceiro', 'combo_tipo', 'combo_mult',
        'forma1_nome', 'forma1_slug', 'forma2_nome', 'forma2_slug'];

    // [id_especie => especie], para montar várias criaturas sem repetir consultas
    public static function todasPorId(): array
    {
        return array_column(self::listarTodos(), null, 'id_especie');
    }

    public static function todasPorSlug(): array
    {
        return array_column(self::listarTodos(), null, 'slug');
    }
}
