<?php
require __DIR__ . '/Base/bootstrap.php';

class CriaturaController
{
    public function executar(string $comando): void
    {
        $idDoUsuario = Sessao::exigirLogin();
        match ($comando) {
            'listar'      => $this->listar($idDoUsuario),
            'buscar'      => $this->buscar($idDoUsuario),
            'definirTime' => $this->definirTime($idDoUsuario),
            'evoluir'     => $this->evoluir($idDoUsuario),
            'adotar'      => $this->adotar($idDoUsuario),
            'renomear'    => $this->renomear($idDoUsuario),
            default       => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    private function listar(int $idDoUsuario): void
    {
        Resposta::sucesso(['criaturas' => Criatura::listarParaCliente($idDoUsuario), 'tamanho_do_time' => Criatura::TAMANHO_DO_TIME]);
    }

    private function buscar(int $idDoUsuario): void
    {
        $criatura = Criatura::detalharParaCliente(Requisicao::parametroInteiro('id'), $idDoUsuario);
        $criatura ? Resposta::sucesso(['criatura' => $criatura]) : Resposta::erro(404, 'Criatura não encontrada.');
    }

    private function definirTime(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $idsDasCriaturas = Requisicao::dados()['ids'] ?? [];
        Criatura::definirTime($idDoUsuario, is_array($idsDasCriaturas) ? $idsDasCriaturas : []);
        Log::registrar('time definido');
        $this->listar($idDoUsuario);
    }

    private function evoluir(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_criatura' => 'obrigatorio|inteiro:1', 'id_habilidade' => 'obrigatorio|inteiro:1']);
        Criatura::evoluir($dados['id_criatura'], $idDoUsuario, $dados['id_habilidade']);
        Log::registrar("criatura {$dados['id_criatura']} liberou a habilidade {$dados['id_habilidade']}");
        Resposta::sucesso(['criatura' => Criatura::detalharParaCliente($dados['id_criatura'], $idDoUsuario)]);
    }

    private function adotar(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_especie' => 'obrigatorio|inteiro:1', 'apelido' => 'texto:2:30']);
        $idNova = Criatura::adotar($idDoUsuario, $dados['id_especie'], $dados['apelido']);
        Log::registrar("adotou a criatura $idNova");
        Resposta::sucesso(['criaturas' => Criatura::listarParaCliente($idDoUsuario)], 201);
    }

    private function renomear(int $idDoUsuario): void
    {
        Sessao::exigirEscrita();
        $dados = Validador::validar(Requisicao::dados(), ['id_criatura' => 'obrigatorio|inteiro:1', 'apelido' => 'obrigatorio|texto:2:30']);
        Criatura::renomear($dados['id_criatura'], $idDoUsuario, $dados['apelido']);
        Resposta::sucesso(['criatura' => Criatura::detalharParaCliente($dados['id_criatura'], $idDoUsuario)]);
    }
}

(new CriaturaController())->executar(Requisicao::comando());
