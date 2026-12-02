<?php
class ValidacaoException extends Exception
{
    public array $erros;

    public function __construct(array $erros, string $mensagem = 'Confira os campos informados.')
    {
        parent::__construct($mensagem);
        $this->erros = $erros;
    }

    public static function com(string $mensagem, string $campo = 'geral'): self
    {
        return new self([$campo => $mensagem], $mensagem);
    }
}
