<?php
// Operações básicas de uma tabela. A classe que usa define TABELA, CHAVE_PRIMARIA e COLUNAS.
trait Crud
{
    public static function listarTodos(): array
    {
        return Conexao::buscarTodos('SELECT * FROM ' . static::TABELA . ' ORDER BY ' . static::CHAVE_PRIMARIA);
    }

    public static function buscarPorId(int $id): ?array
    {
        return Conexao::buscarUm('SELECT * FROM ' . static::TABELA . ' WHERE ' . static::CHAVE_PRIMARIA . ' = ?', [$id]);
    }

    public static function inserir(array $dados): int
    {
        $valores = self::somenteColunasConhecidas($dados);
        $colunas = implode(', ', array_keys($valores));
        Conexao::executar('INSERT INTO ' . static::TABELA . " ($colunas) VALUES (" . Conexao::marcadores($valores) . ')', array_values($valores));
        return Conexao::ultimoId();
    }

    public static function atualizar(int $id, array $dados): void
    {
        $valores = self::somenteColunasConhecidas($dados);
        $atribuicoes = implode(', ', array_map(fn($coluna) => "$coluna = ?", array_keys($valores)));
        Conexao::executar('UPDATE ' . static::TABELA . " SET $atribuicoes WHERE " . static::CHAVE_PRIMARIA . ' = ?', [...array_values($valores), $id]);
    }

    public static function excluir(int $id): bool
    {
        return Conexao::executar('DELETE FROM ' . static::TABELA . ' WHERE ' . static::CHAVE_PRIMARIA . ' = ?', [$id])->rowCount() > 0;
    }

    // Nunca deixa um nome de coluna vindo de fora entrar no SQL
    private static function somenteColunasConhecidas(array $dados): array
    {
        return array_intersect_key($dados, array_flip(static::COLUNAS));
    }
}
