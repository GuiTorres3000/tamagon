<?php
require __DIR__ . '/Base/bootstrap.php';

class UsuarioController
{
    const TAMANHO_MAXIMO_DA_FOTO = 2 * 1024 * 1024;
    const EXTENSAO_POR_TIPO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function executar(string $comando): void
    {
        $idDoUsuario = Sessao::exigirLogin();
        if ($comando === 'foto') {
            $this->mostrarFoto($idDoUsuario);
        }
        Sessao::exigirEscrita();
        match ($comando) {
            'atualizarNome' => $this->atualizarNome($idDoUsuario),
            'atualizarFoto' => $this->atualizarFoto($idDoUsuario),
            default         => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    private function atualizarNome(int $idDoUsuario): void
    {
        $dados = Validador::validar(Requisicao::dados(), ['nome' => 'obrigatorio|texto:2:60']);
        Usuario::atualizarNome($idDoUsuario, $dados['nome']);
        Resposta::sucesso(['usuario' => Usuario::dadosPublicos(Usuario::buscarPorId($idDoUsuario))]);
    }

    private function atualizarFoto(int $idDoUsuario): void
    {
        $arquivo = $_FILES['foto'] ?? null;
        if (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
            throw ValidacaoException::com('Escolha uma imagem de até 2 MB.', 'foto');
        }
        if ($arquivo['size'] > self::TAMANHO_MAXIMO_DA_FOTO) {
            throw ValidacaoException::com('Imagem maior que 2 MB.', 'foto');
        }
        $tipoReal = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        $dimensoes = @getimagesize($arquivo['tmp_name']);
        if (!isset(self::EXTENSAO_POR_TIPO[$tipoReal]) || !$dimensoes || $dimensoes[0] > 4000 || $dimensoes[1] > 4000) {
            throw ValidacaoException::com('Use uma imagem JPG, PNG ou WebP de até 4000 x 4000 px.', 'foto');
        }

        if (Config::guardaNoBanco()) {
            Usuario::atualizarFotoNoBanco($idDoUsuario, file_get_contents($arquivo['tmp_name']), $tipoReal);
            Log::registrar('foto de perfil atualizada (banco)');
        } else {
            $nomeDoArquivo = bin2hex(random_bytes(12)) . '.' . self::EXTENSAO_POR_TIPO[$tipoReal];
            move_uploaded_file($arquivo['tmp_name'], RAIZ_DO_PROJETO . '/uploads/' . $nomeDoArquivo);
            $fotoAnterior = Usuario::atualizarFoto($idDoUsuario, $nomeDoArquivo);
            if ($fotoAnterior && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $fotoAnterior)) {
                @unlink(RAIZ_DO_PROJETO . '/uploads/' . $fotoAnterior);
            }
            Log::registrar("foto de perfil atualizada ($nomeDoArquivo)");
        }
        Resposta::sucesso(['usuario' => Usuario::dadosPublicos(Usuario::buscarPorId($idDoUsuario))]);
    }

    private function mostrarFoto(int $idDoUsuario): void
    {
        $foto = Usuario::fotoNoBanco($idDoUsuario);
        if (!$foto || !isset(self::EXTENSAO_POR_TIPO[$foto['foto_tipo']])) {
            Resposta::erro(404, 'Sem foto.');
        }
        header('Content-Type: ' . $foto['foto_tipo']);
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        echo $foto['foto_dados'];
        exit;
    }
}

(new UsuarioController())->executar(Requisicao::comando());
