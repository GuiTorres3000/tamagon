<?php
// Lê config/config.php. Uso: Config::valor('banco.host')
class Config
{
    private static ?array $configuracao = null;

    public static function valor(string $chave, $padrao = null)
    {
        self::$configuracao ??= require RAIZ_DO_PROJETO . '/config/config.php';

        $atual = self::$configuracao;
        foreach (explode('.', $chave) as $parte) {
            if (!is_array($atual) || !array_key_exists($parte, $atual)) {
                return $padrao;
            }
            $atual = $atual[$parte];
        }
        return $atual;
    }
}
