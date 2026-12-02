<?php
// Base dos três cadastros simples do painel admin (espécies, itens, habilidades).
abstract class CadastroController
{
    abstract protected function classeDoModelo(): string;
    abstract protected function regrasDeValidacao(): array;

    protected function validarRegrasExtras(array $dados): void
    {
    }

    public function executar(string $comando): void
    {
        Sessao::exigirAdmin();
        match ($comando) {
            'listar'    => $this->listar(),
            'inserir'   => $this->inserir(),
            'atualizar' => $this->atualizar(),
            'excluir'   => $this->excluir(),
            default     => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    private function listar(): void
    {
        $modelo = $this->classeDoModelo();
        Resposta::sucesso(['registros' => $modelo::listarTodos()]);
    }

    private function inserir(): void
    {
        Sessao::exigirEscrita();
        $modelo = $this->classeDoModelo();
        $dados = $this->dadosValidados();
        $idNovo = $modelo::inserir($dados);
        Log::registrar("admin inseriu $modelo #$idNovo");
        Resposta::sucesso(['registro' => $modelo::buscarPorId($idNovo)], 201);
    }

    private function atualizar(): void
    {
        Sessao::exigirEscrita();
        $modelo = $this->classeDoModelo();
        $id = (int)(Requisicao::dados()['id'] ?? 0);
        if (!$modelo::buscarPorId($id)) {
            Resposta::erro(404, 'Registro não encontrado.');
        }
        $modelo::atualizar($id, $this->dadosValidados());
        Log::registrar("admin atualizou $modelo #$id");
        Resposta::sucesso(['registro' => $modelo::buscarPorId($id)]);
    }

    private function excluir(): void
    {
        Sessao::exigirEscrita();
        $modelo = $this->classeDoModelo();
        $id = (int)(Requisicao::dados()['id'] ?? 0);
        try {
            $excluiu = $modelo::excluir($id);
        } catch (PDOException $erro) {
            if ($erro->getCode() !== '23000') {
                throw $erro;
            }
            Resposta::erro(409, 'Não dá para excluir: este registro está em uso.');
        }
        if (!$excluiu) {
            Resposta::erro(404, 'Registro não encontrado.');
        }
        Log::registrar("admin excluiu $modelo #$id");
        Resposta::sucesso();
    }

    private function dadosValidados(): array
    {
        $dados = Validador::validar(Requisicao::dados(), $this->regrasDeValidacao());
        $this->validarRegrasExtras($dados);
        return $dados;
    }
}
