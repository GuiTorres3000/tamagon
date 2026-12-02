<?php
// Validação no servidor. Cada campo recebe regras separadas por "|":
//   obrigatorio | texto:min:max | email | inteiro:min:max | decimal:min:max | opcoes:a,b,c | senha | cor | slug | imagem | codigo
class Validador
{
    public static function validar(array $dados, array $regrasPorCampo): array
    {
        $valoresLimpos = [];
        $erros = [];

        foreach ($regrasPorCampo as $campo => $regrasEmTexto) {
            $regras = explode('|', $regrasEmTexto);
            $valor = $dados[$campo] ?? null;
            if (is_string($valor)) {
                $valor = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $valor));
            }

            if ($valor === null || $valor === '') {
                if (in_array('obrigatorio', $regras, true)) {
                    $erros[$campo] = 'Campo obrigatório.';
                }
                $valoresLimpos[$campo] = null;
                continue;
            }

            foreach ($regras as $regra) {
                $argumentos = explode(':', $regra);
                $tipo = array_shift($argumentos);
                $mensagemDeErro = self::verificar($tipo, $argumentos, $valor);
                if ($mensagemDeErro !== null) {
                    $erros[$campo] = $mensagemDeErro;
                    break;
                }
            }
            $valoresLimpos[$campo] = self::converter($regras, $valor);
        }

        if ($erros) {
            throw new ValidacaoException($erros);
        }
        return $valoresLimpos;
    }

    public static function exigirIguais(array $dados, string $campo, string $confirmacao): void
    {
        if (($dados[$campo] ?? '') !== ($dados[$confirmacao] ?? '')) {
            throw new ValidacaoException([$confirmacao => 'Os valores não conferem.']);
        }
    }

    private static function converter(array $regras, $valor)
    {
        foreach ($regras as $regra) {
            if (str_starts_with($regra, 'inteiro')) return (int)$valor;
            if (str_starts_with($regra, 'decimal')) return (float)$valor;
        }
        return $valor;
    }

    private static function verificar(string $tipo, array $argumentos, $valor): ?string
    {
        $minimo = $argumentos[0] ?? null;
        $maximo = $argumentos[1] ?? null;

        switch ($tipo) {
            case 'texto':
                if (!is_string($valor)) return 'Valor inválido.';
                if ($minimo !== null && mb_strlen($valor) < (int)$minimo) return "Mínimo de $minimo caracteres.";
                if ($maximo !== null && mb_strlen($valor) > (int)$maximo) return "Máximo de $maximo caracteres.";
                return null;
            case 'email':
                return (is_string($valor) && mb_strlen($valor) <= 120 && filter_var($valor, FILTER_VALIDATE_EMAIL)) ? null : 'E-mail inválido.';
            case 'inteiro':
                if (filter_var($valor, FILTER_VALIDATE_INT) === false) return 'Informe um número inteiro.';
                if ($minimo !== null && (int)$valor < (int)$minimo) return "Valor mínimo: $minimo.";
                if ($maximo !== null && (int)$valor > (int)$maximo) return "Valor máximo: $maximo.";
                return null;
            case 'decimal':
                if (!is_numeric($valor)) return 'Informe um número.';
                if ($minimo !== null && (float)$valor < (float)$minimo) return "Valor mínimo: $minimo.";
                if ($maximo !== null && (float)$valor > (float)$maximo) return "Valor máximo: $maximo.";
                return null;
            case 'opcoes':
                return in_array((string)$valor, explode(',', $minimo ?? ''), true) ? null : 'Opção inválida.';
            case 'senha':
                if (!is_string($valor) || mb_strlen($valor) < 8) return 'A senha precisa ter ao menos 8 caracteres.';
                if (mb_strlen($valor) > 72) return 'A senha pode ter no máximo 72 caracteres.';
                return (preg_match('/[A-Za-z]/', $valor) && preg_match('/\d/', $valor)) ? null : 'Use letras e números na senha.';
            case 'cor':
                return preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$valor) ? null : 'Use uma cor no formato #RRGGBB.';
            case 'slug':
                return preg_match('/^[a-z0-9-]{2,40}$/', (string)$valor) ? null : 'Use letras minúsculas, números e hífen.';
            case 'imagem':
                return preg_match('#^assets/img/[a-z0-9_/-]+\.(png|svg|webp)$#', (string)$valor) ? null : 'Caminho de imagem inválido.';
            case 'codigo':
                return preg_match('/^[A-Z0-9]{8}$/', strtoupper((string)$valor)) ? null : 'O código tem 8 letras ou números.';
        }
        return null; // "obrigatorio" e regras desconhecidas não geram erro aqui
    }
}
