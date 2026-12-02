<?php
class SessaoNoBanco implements SessionHandlerInterface
{
    public function open($caminho, $nome): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($idDaSessao): string|false
    {
        $dados = Conexao::executar('SELECT dados FROM sessoes WHERE id_sessao = ?', [$idDaSessao])->fetchColumn();
        return $dados === false ? '' : (string)$dados;
    }

    public function write($idDaSessao, $dados): bool
    {
        Conexao::executar(
            'INSERT INTO sessoes (id_sessao, dados, atualizada_em) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE dados = VALUES(dados), atualizada_em = VALUES(atualizada_em)',
            [$idDaSessao, $dados, time()]
        );
        return true;
    }

    public function destroy($idDaSessao): bool
    {
        Conexao::executar('DELETE FROM sessoes WHERE id_sessao = ?', [$idDaSessao]);
        return true;
    }

    public function gc($segundos): int|false
    {
        return Conexao::executar('DELETE FROM sessoes WHERE atualizada_em < ?', [time() - $segundos])->rowCount();
    }
}
