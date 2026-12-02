<?php
// Envio de e-mail com mail() do PHP. Em desenvolvimento (driver "arquivo") grava em logs/email.log.
class Email
{
    public static function enviar(string $destinatario, string $assunto, string $mensagem, ?string $responderPara = null): bool
    {
        $destinatario = self::semQuebraDeLinha($destinatario);
        $assunto = self::semQuebraDeLinha($assunto);

        if (Config::valor('email.driver') === 'arquivo') {
            $registro = '=== ' . date('Y-m-d H:i:s') . " ===\nPara: $destinatario\nAssunto: $assunto\n\n$mensagem\n\n";
            return (bool)file_put_contents(RAIZ_DO_PROJETO . '/logs/email.log', $registro, FILE_APPEND | LOCK_EX);
        }

        $cabecalhos = [
            'From: Tamagon <' . self::semQuebraDeLinha((string)Config::valor('email.remetente')) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];
        if ($responderPara && filter_var($responderPara, FILTER_VALIDATE_EMAIL)) {
            $cabecalhos[] = 'Reply-To: ' . self::semQuebraDeLinha($responderPara);
        }
        return mail($destinatario, mb_encode_mimeheader($assunto, 'UTF-8'), $mensagem, implode("\r\n", $cabecalhos));
    }

    // Impede injeção de cabeçalhos (Bcc, Cc...) por quebra de linha
    private static function semQuebraDeLinha(string $texto): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $texto));
    }
}
