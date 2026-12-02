<?php
require __DIR__ . '/Base/bootstrap.php';

// Dados públicos (sem login): listagens de criaturas e itens e o detalhe de um registro.
class CatalogoController
{
    const MODELO_POR_TIPO = ['especie' => 'Especie', 'item' => 'Item', 'habilidade' => 'Habilidade'];

    public function executar(string $comando): void
    {
        match ($comando) {
            'especies' => Resposta::sucesso(['especies' => Especie::listarTodos()]),
            'itens'    => Resposta::sucesso(['itens' => Item::listarTodos()]),
            'detalhe'  => $this->detalhe(),
            default    => Resposta::erro(404, 'Comando inexistente.'),
        };
    }

    // Um único endpoint busca qualquer tipo: ?command=detalhe&tipo=especie&id=1
    private function detalhe(): void
    {
        $tipo = (string)($_GET['tipo'] ?? '');
        $modelo = self::MODELO_POR_TIPO[$tipo] ?? null;
        $registro = $modelo ? $modelo::buscarPorId(Requisicao::parametroInteiro('id')) : null;
        if (!$registro) {
            Resposta::erro(404, 'Registro não encontrado.');
        }

        $extras = [];
        if ($tipo === 'especie') {
            $extras['habilidades'] = Habilidade::daEspecie((int)$registro['id_especie']);
            $extras['parceira'] = $registro['combo_parceiro'] ? Especie::buscarPorId((int)$registro['combo_parceiro']) : null;
        }
        if ($tipo === 'habilidade') {
            $extras['especie'] = Especie::buscarPorId((int)$registro['id_especie']);
        }
        Resposta::sucesso(['tipo' => $tipo, 'registro' => $registro] + $extras);
    }
}

(new CatalogoController())->executar(Requisicao::comando());
