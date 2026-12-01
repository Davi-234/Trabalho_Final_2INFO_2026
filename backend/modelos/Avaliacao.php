<?php

require_once __DIR__ . "/Projeto.php";
require_once __DIR__ . "/Usuario.php";

class Avaliacao
{
    private ?int $id;
    private int $nota;
    private DateTime $data_criacao;
    private Projeto $projeto;
    private Usuario $usuario;
    private bool $curtiu = false;

    public function __construct(
        int $nota,
        Projeto $projeto,
        Usuario $usuario,
        ?DateTime $data_criacao = null,
        ?int $id = null,
        bool $curtiu = false
    ) {
        $this->id = $id;
        $this->mudarNota($nota);
        $this->projeto = $projeto;
        $this->usuario = $usuario;
        $this->data_criacao = $data_criacao ?? new DateTime();
        $this->curtiu = $curtiu;
    }

    public function pegarId(): int
    {
        return $this->id;
    }

    public function mudarNota(int $nota): void
    {
        if ($nota < 1 || $nota > 5) {
            throw new InvalidArgumentException(
                "A nota deve estar entre 1 e 5."
            );
        }

        $this->nota = $nota;
    }


    public function pegarNota(): int
    {
        return $this->nota;
    }


    public function mudarDataCriacao(DateTime $data_criacao): void
    {
        $this->data_criacao = $data_criacao;
    }


    public function pegarDataCriacao(): DateTime
    {
        return $this->data_criacao;
    }


    public function mudarProjeto(Projeto $projeto): void
    {
        $this->projeto = $projeto;
    }


    public function pegarProjeto(): Projeto
    {
        return $this->projeto;
    }


    public function mudarUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }


    public function pegarUsuario(): Usuario
    {
        return $this->usuario;
    }

    public function curtir(): void
    {
        $this->curtiu = true;
    }


    public function tirarCurtida(): void
    {
        $this->curtiu = false;
    }

    public function pegarCurtida(): bool
    {
        return $this->curtiu;
    }
}
