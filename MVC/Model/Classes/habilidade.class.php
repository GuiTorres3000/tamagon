<?php
class Habilidade
{
    use Crud;

    const TABELA = 'habilidades';
    const CHAVE_PRIMARIA = 'id_habilidade';
    const COLUNAS = ['id_especie', 'nome', 'descricao', 'ramo', 'tier', 'custo_pontos', 'id_requisito', 'tipo', 'efeito', 'alvo', 'valor', 'recarga', 'stat'];

    public static function listarTodos(): array
    {
        return Conexao::buscarTodos('SELECT h.*, e.nome AS especie FROM habilidades h JOIN especies e USING (id_especie) ORDER BY h.id_especie, h.ramo, h.tier');
    }

    public static function daEspecie(int $idEspecie): array
    {
        return Conexao::buscarTodos('SELECT * FROM habilidades WHERE id_especie = ? ORDER BY ramo, tier, id_habilidade', [$idEspecie]);
    }

    // [id_especie => [habilidades]]
    public static function todasPorEspecie(): array
    {
        $porEspecie = [];
        foreach (Conexao::buscarTodos('SELECT * FROM habilidades ORDER BY id_especie, ramo, tier, id_habilidade') as $habilidade) {
            $porEspecie[(int)$habilidade['id_especie']][] = $habilidade;
        }
        return $porEspecie;
    }
}
