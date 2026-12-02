<?php
// Cliente da LLM (Google Gemini, API generateContent). Sem chave ou com falha, devolve null
// e quem chamou usa uma resposta local de reserva.
class Llm
{
    // $mensagens: [['papel' => 'user'|'model', 'texto' => '...'], ...], da mais antiga para a mais nova.
    // É o histórico da conversa: é assim que o modelo "lembra" do que já foi dito.
    public static function conversar(string $instrucoes, array $mensagens): ?string
    {
        $chave = (string)Config::valor('llm.chave', '');
        if ($chave === '' || !$mensagens) {
            return null;
        }
        $endereco = rtrim((string)Config::valor('llm.url_base'), '/') . '/models/' . rawurlencode((string)Config::valor('llm.modelo')) . ':generateContent';
        $conteudos = array_map(fn($mensagem) => ['role' => $mensagem['papel'], 'parts' => [['text' => $mensagem['texto']]]], $mensagens);
        $corpo = json_encode([
            'systemInstruction' => ['parts' => [['text' => $instrucoes]]],
            'contents'          => $conteudos,
            'generationConfig'  => ['temperature' => 1.0, 'maxOutputTokens' => 900],
        ], JSON_UNESCAPED_UNICODE);

        $conexao = curl_init($endereco);
        curl_setopt_array($conexao, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $corpo,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . $chave], // chave no cabeçalho, nunca na URL
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resposta = curl_exec($conexao);
        $statusHttp = (int)curl_getinfo($conexao, CURLINFO_HTTP_CODE);
        curl_close($conexao);

        if ($resposta === false || $statusHttp !== 200) {
            Log::registrar("LLM falhou (HTTP $statusHttp)");
            return null;
        }
        $texto = '';
        foreach (json_decode($resposta, true)['candidates'][0]['content']['parts'] ?? [] as $parte) {
            if (!empty($parte['text']) && empty($parte['thought'])) {
                $texto .= $parte['text'];
            }
        }
        return trim($texto) ?: null;
    }
}
