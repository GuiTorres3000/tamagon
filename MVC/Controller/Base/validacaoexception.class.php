<?php
// Erro de dados inválidos. Vira resposta 422 com a mensagem de cada campo.
class ValidacaoException extends Exception
{
    public array $erros;

    public function __construct(array $erros, string $mensagem = 'Confira os campos informados.')
    {
        parent::__construct($mensagem);
        $this->erros = $erros;
    }

    // Atalho para erros de regra de negócio com uma mensagem só
    public static function com(string $mensagem, string $campo = 'geral'): self
    {
        return new self([$campo => $mensagem], $mensagem);
    }
}
