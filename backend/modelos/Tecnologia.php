<?php

class Tecnologia
{
    private ?int $id;
    private string $nome;


    public function __construct(
        string $nome,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->nome = $nome;
    }


    


    public function pegarId(): int
    {
        return $this->id;
    }


    public function mudarNome(string $nome): void
    {
        $this->nome = $nome;
    }


    public function pegarNome(): string
    {
        return $this->nome;
    }
}
