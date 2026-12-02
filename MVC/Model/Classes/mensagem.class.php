<?php
// Mensagens da conversa entre o dono e uma criatura (tabela mensagens, 1..n com criaturas).
// Guardar a conversa no banco é o que dá "memória" à criatura.
class Mensagem
{
    const MAXIMO_GUARDADO = 200; // por criatura; as mais antigas saem

    // Últimas mensagens, da mais antiga para a mais nova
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
        // Mantém só as últimas MAXIMO_GUARDADO mensagens desta criatura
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
