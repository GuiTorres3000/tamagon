<?php
// Conexão única com o MySQL (PDO). As credenciais ficam em config/config.php, fora do git.
class Conexao
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $endereco = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                Config::valor('banco.host'), Config::valor('banco.porta', 3306), Config::valor('banco.nome'));
            self::$pdo = new PDO($endereco, Config::valor('banco.usuario'), Config::valor('banco.senha'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    // Executa SQL com parâmetros (sempre prepared statement)
    public static function executar(string $sql, array $parametros = []): PDOStatement
    {
        $consulta = self::pdo()->prepare($sql);
        $consulta->execute($parametros);
        return $consulta;
    }

    public static function buscarUm(string $sql, array $parametros = []): ?array
    {
        return self::executar($sql, $parametros)->fetch() ?: null;
    }

    public static function buscarTodos(string $sql, array $parametros = []): array
    {
        return self::executar($sql, $parametros)->fetchAll();
    }

    public static function ultimoId(): int
    {
        return (int)self::pdo()->lastInsertId();
    }

    // Roda a função dentro de uma transação: tudo ou nada
    public static function emTransacao(callable $operacao)
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $resultado = $operacao();
            $pdo->commit();
            return $resultado;
        } catch (Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        }
    }

    // "?, ?, ?" para usar em IN (...)
    public static function marcadores(array $valores): string
    {
        return implode(', ', array_fill(0, count($valores), '?'));
    }
}
