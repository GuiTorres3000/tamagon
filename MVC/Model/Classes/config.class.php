<?php
class Config
{
    private static ?array $configuracao = null;

    public static function valor(string $chave, $padrao = null)
    {
        self::$configuracao ??= self::carregar();

        $atual = self::$configuracao;
        foreach (explode('.', $chave) as $parte) {
            if (!is_array($atual) || !array_key_exists($parte, $atual)) {
                return $padrao;
            }
            $atual = $atual[$parte];
        }
        return $atual;
    }

    private static function carregar(): array
    {
        $arquivo = RAIZ_DO_PROJETO . '/config/config.php';
        return is_file($arquivo) ? require $arquivo : self::doAmbiente();
    }

    private static function doAmbiente(): array
    {
        $env = fn(string $nome, $padrao = null) => ($valor = getenv($nome)) === false || $valor === '' ? $padrao : $valor;
        return [
            'app' => [
                'url'      => rtrim((string)$env('TAMAGON_URL', ''), '/'),
                'ambiente' => 'producao',
            ],
            'armazenamento' => $env('TAMAGON_ARMAZENAMENTO', 'banco'),
            'banco' => [
                'host'    => $env('TAMAGON_DB_HOST'),
                'porta'   => (int)$env('TAMAGON_DB_PORTA', 3306),
                'nome'    => $env('TAMAGON_DB_NOME'),
                'usuario' => $env('TAMAGON_DB_USUARIO'),
                'senha'   => $env('TAMAGON_DB_SENHA'),
                'ssl_ca'  => $env('TAMAGON_DB_SSL_CA'),
            ],
            'email' => [
                'driver'               => $env('TAMAGON_EMAIL_DRIVER', 'brevo'),
                'remetente'            => $env('TAMAGON_EMAIL_REMETENTE'),
                'destinatario_contato' => $env('TAMAGON_EMAIL_CONTATO'),
                'brevo_chave'          => $env('TAMAGON_BREVO_CHAVE', ''),
            ],
            'llm' => [
                'chave'           => $env('TAMAGON_GEMINI_CHAVE', ''),
                'modelo'          => $env('TAMAGON_GEMINI_MODELO', 'gemini-3.1-flash-lite'),
                'url_base'        => 'https://generativelanguage.googleapis.com/v1beta',
                'limite_por_hora' => (int)$env('TAMAGON_LIMITE_CONVERSA', 60),
            ],
        ];
    }

    public static function guardaNoBanco(): bool
    {
        return self::valor('armazenamento', 'arquivo') === 'banco';
    }
}
