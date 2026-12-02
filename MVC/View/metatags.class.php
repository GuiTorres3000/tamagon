<?php
// Título, descrição e imagem de cada rota do React. O index.php escreve isso no HTML inicial,
// então buscadores e prévias de link (WhatsApp, redes sociais) enxergam as tags sem rodar JavaScript.
class MetaTags
{
    const DESCRICAO_PADRAO = 'Cuide de criaturas fofas, evolua cada uma em dois caminhos e vença batalhas por turnos com um time de 3.';

    const ROTAS_PUBLICAS = [
        '/'                => ['Tamagon: batalhas por turnos com seu pet', self::DESCRICAO_PADRAO],
        '/criaturas'       => ['Criaturas', 'Conheça as espécies do Tamagon, seus combos e as duas evoluções de cada uma.'],
        '/loja'            => ['Loja', 'Comida e descanso para suas criaturas, comprados com as moedas ganhas nas batalhas.'],
        '/termos'          => ['Termos, privacidade e plágio', 'Termos de serviço, política de privacidade (LGPD) e política de plágio do Tamagon.'],
        '/contato'         => ['Fale conosco', 'Dúvidas, sugestões ou problemas com o Tamagon? Mande uma mensagem.'],
        '/cadastro'        => ['Criar conta', 'Crie sua conta e receba 4 criaturas, 120 moedas e itens para começar.'],
    ];

    const ROTAS_SEM_INDEXACAO = ['/entrar', '/recuperar-senha', '/redefinir-senha', '/perfil', '/carrinho', '/time', '/arenas', '/batalha', '/admin', '/admin/logs'];

    public static function daRota(string $caminho): array
    {
        if (isset(self::ROTAS_PUBLICAS[$caminho])) {
            [$titulo, $descricao] = self::ROTAS_PUBLICAS[$caminho];
            return self::montar($titulo, $descricao);
        }
        if (preg_match('#^/detalhe/(especie|item|habilidade)/(\d+)$#', $caminho, $partes)) {
            return self::doDetalhe($partes[1], (int)$partes[2]);
        }
        if (in_array($caminho, self::ROTAS_SEM_INDEXACAO, true) || preg_match('#^/criatura/\d+$#', $caminho)) {
            return self::montar('Tamagon', self::DESCRICAO_PADRAO, indexar: false);
        }
        return self::montar('Página não encontrada', self::DESCRICAO_PADRAO, indexar: false, status: 404);
    }

    private static function doDetalhe(string $tipo, int $id): array
    {
        $registro = match ($tipo) {
            'especie'    => Especie::buscarPorId($id),
            'item'       => Item::buscarPorId($id),
            'habilidade' => Habilidade::buscarPorId($id),
        };
        if (!$registro) {
            return self::montar('Página não encontrada', self::DESCRICAO_PADRAO, indexar: false, status: 404);
        }
        $imagem = $tipo === 'especie' ? $registro['imagem'] : 'assets/img/og-tamagon.png';
        return self::montar($registro['nome'], $registro['descricao'], $imagem, tipo: 'article');
    }

    private static function montar(string $titulo, string $descricao, string $imagem = 'assets/img/og-tamagon.png', bool $indexar = true, int $status = 200, string $tipo = 'website'): array
    {
        $tituloCompleto = str_starts_with($titulo, 'Tamagon') ? $titulo : "$titulo | Tamagon";
        return ['titulo' => $tituloCompleto, 'descricao' => $descricao, 'imagem' => $imagem, 'indexar' => $indexar, 'status' => $status, 'tipo' => $tipo];
    }
}
