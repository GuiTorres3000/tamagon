<?php
require __DIR__ . '/Base/bootstrap.php';

class HabilidadeController extends CadastroController
{
    protected function classeDoModelo(): string
    {
        return 'Habilidade';
    }

    protected function regrasDeValidacao(): array
    {
        return [
            'id_especie' => 'obrigatorio|inteiro:1', 'nome' => 'obrigatorio|texto:2:40', 'descricao' => 'obrigatorio|texto:5:240',
            'ramo' => 'obrigatorio|inteiro:0:2', 'tier' => 'obrigatorio|inteiro:0:3', 'custo_pontos' => 'obrigatorio|inteiro:0:5',
            'id_requisito' => 'inteiro:1', 'tipo' => 'obrigatorio|opcoes:ativa,passiva,combo',
            'efeito' => 'opcoes:dano,cura,escudo,provocar,veneno', 'alvo' => 'opcoes:inimigo,todos_inimigos,aliado,todos_aliados,si',
            'valor' => 'obrigatorio|decimal:0:20', 'recarga' => 'obrigatorio|inteiro:0:6', 'stat' => 'opcoes:vida,ataque,velocidade',
        ];
    }

    protected function validarRegrasExtras(array $dados): void
    {
        if ($dados['tipo'] === 'ativa' && (!$dados['efeito'] || !$dados['alvo'])) {
            throw ValidacaoException::com('Habilidade ativa precisa de efeito e alvo.', 'efeito');
        }
        if ($dados['tipo'] === 'passiva' && !$dados['stat']) {
            throw ValidacaoException::com('Habilidade passiva precisa de um atributo.', 'stat');
        }
        if (!Especie::buscarPorId($dados['id_especie'])) {
            throw ValidacaoException::com('Espécie inexistente.', 'id_especie');
        }
    }
}

(new HabilidadeController())->executar(Requisicao::comando());
