<?php
class Conexao
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $endereco = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                Config::valor('banco.host'), Config::valor('banco.porta', 3306), Config::valor('banco.nome'));
            $opcoes = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            self::$pdo = new PDO($endereco, Config::valor('banco.usuario'), Config::valor('banco.senha'), $opcoes + self::opcoesDeSsl());
        }
        return self::$pdo;
    }

    public static function opcoesDeSsl(): array
    {
        $certificado = (string)Config::valor('banco.ssl_ca', '');
        if ($certificado === '') {
            return [];
        }
        $prefixo = class_exists('Pdo\\Mysql') ? 'Pdo\\Mysql::ATTR_' : 'PDO::MYSQL_ATTR_';
        return [
            constant($prefixo . 'SSL_CA')                 => str_starts_with($certificado, '/') ? $certificado : RAIZ_DO_PROJETO . '/' . $certificado,
            constant($prefixo . 'SSL_VERIFY_SERVER_CERT') => true,
        ];
    }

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

    public static function marcadores(array $valores): string
    {
        return implode(', ', array_fill(0, count($valores), '?'));
    }
}
