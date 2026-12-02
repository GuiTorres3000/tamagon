<?php
class Mensagem
{
    const MAXIMO_GUARDADO = 200;

    public static function ultimas(int $idCriatura, int $quantidade): array
    {
        $linhas = Conexao::buscarTodos(
            'SELECT id_mensagem, autor, texto, fonte, criado_em FROM mensagens WHERE id_criatura = ? ORDER BY id_mensagem DESC LIMIT ' . max(1, $quantidade),
            [$idCriatura]
        );
        return array_reverse(array_map(fn($linha) => [
            'id_mensagem' => (int)$linha['id_mensagem'],
            'autor'       => $linha['autor'],
            'texto'       => $linha['texto'],
            'fonte'       => $linha['fonte'],
            'criado_em'   => $linha['criado_em'],
        ], $linhas));
    }

    public static function quantidade(int $idCriatura): int
    {
        return (int)Conexao::executar('SELECT COUNT(*) FROM mensagens WHERE id_criatura = ?', [$idCriatura])->fetchColumn();
    }

    public static function adicionar(int $idCriatura, string $autor, string $texto, ?string $fonte = null): array
    {
        Conexao::executar('INSERT INTO mensagens (id_criatura, autor, texto, fonte) VALUES (?, ?, ?, ?)', [$idCriatura, $autor, mb_substr($texto, 0, 600), $fonte]);
        $idNovo = Conexao::ultimoId();
        Conexao::executar(
            'DELETE FROM mensagens WHERE id_criatura = ? AND id_mensagem < (
                SELECT corte FROM (SELECT id_mensagem AS corte FROM mensagens WHERE id_criatura = ? ORDER BY id_mensagem DESC LIMIT 1 OFFSET ' . (self::MAXIMO_GUARDADO - 1) . ') AS ultimas
            )',
            [$idCriatura, $idCriatura]
        );
        return ['id_mensagem' => $idNovo, 'autor' => $autor, 'texto' => mb_substr($texto, 0, 600), 'fonte' => $fonte, 'criado_em' => date('Y-m-d H:i:s')];
    }

    public static function apagarDaCriatura(int $idCriatura): void
    {
        Conexao::executar('DELETE FROM mensagens WHERE id_criatura = ?', [$idCriatura]);
    }
}
