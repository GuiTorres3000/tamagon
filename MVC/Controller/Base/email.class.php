<?php
class Email
{
    public static function enviar(string $destinatario, string $assunto, string $mensagem, ?string $responderPara = null): bool
    {
        $destinatario = self::semQuebraDeLinha($destinatario);
        $assunto = self::semQuebraDeLinha($assunto);
        $responderPara = $responderPara && filter_var($responderPara, FILTER_VALIDATE_EMAIL) ? self::semQuebraDeLinha($responderPara) : null;
        $remetente = self::semQuebraDeLinha((string)Config::valor('email.remetente'));

        return match (Config::valor('email.driver')) {
            'arquivo' => self::paraArquivo($destinatario, $assunto, $mensagem),
            'brevo'   => self::peloBrevo($remetente, $destinatario, $assunto, $mensagem, $responderPara),
            default   => self::peloMail($remetente, $destinatario, $assunto, $mensagem, $responderPara),
        };
    }

    private static function paraArquivo(string $destinatario, string $assunto, string $mensagem): bool
    {
        $registro = '=== ' . date('Y-m-d H:i:s') . " ===\nPara: $destinatario\nAssunto: $assunto\n\n$mensagem\n\n";
        return (bool)file_put_contents(RAIZ_DO_PROJETO . '/logs/email.log', $registro, FILE_APPEND | LOCK_EX);
    }

    private static function peloMail(string $remetente, string $destinatario, string $assunto, string $mensagem, ?string $responderPara): bool
    {
        $cabecalhos = ['From: Tamagon <' . $remetente . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8'];
        if ($responderPara) {
            $cabecalhos[] = 'Reply-To: ' . $responderPara;
        }
        $parametros = filter_var($remetente, FILTER_VALIDATE_EMAIL) ? '-f' . $remetente : '';
        return mail($destinatario, mb_encode_mimeheader($assunto, 'UTF-8'), $mensagem, implode("\r\n", $cabecalhos), $parametros);
    }

    private static function peloBrevo(string $remetente, string $destinatario, string $assunto, string $mensagem, ?string $responderPara): bool
    {
        $chave = (string)Config::valor('email.brevo_chave', '');
        if ($chave === '' || !filter_var($remetente, FILTER_VALIDATE_EMAIL)) {
            Log::registrar('e-mail não enviado: Brevo sem chave ou remetente');
            return false;
        }
        $corpo = ['sender' => ['name' => 'Tamagon', 'email' => $remetente], 'to' => [['email' => $destinatario]], 'subject' => $assunto, 'textContent' => $mensagem];
        if ($responderPara) {
            $corpo['replyTo'] = ['email' => $responderPara];
        }

        $conexao = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($conexao, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($corpo, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json', 'api-key: ' . $chave],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
        ]);
        curl_exec($conexao);
        $statusHttp = (int)curl_getinfo($conexao, CURLINFO_HTTP_CODE);
        curl_close($conexao);

        if ($statusHttp < 200 || $statusHttp >= 300) {
            Log::registrar("e-mail pelo Brevo falhou (HTTP $statusHttp)");
            return false;
        }
        return true;
    }

    private static function semQuebraDeLinha(string $texto): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $texto));
    }
}
