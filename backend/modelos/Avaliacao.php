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
<<<<<<< HEAD
    private bool $curtiu = false;
=======

>>>>>>> 8899227164f21c7d1695d7c5513522e99c89740c

    public function __construct(
        int $nota,
        Projeto $projeto,
        Usuario $usuario,
        ?DateTime $data_criacao = null,
<<<<<<< HEAD
        ?int $id = null,
        bool $curtiu = false
=======
        ?int $id = null
>>>>>>> 8899227164f21c7d1695d7c5513522e99c89740c
    ) {
        $this->id = $id;
        $this->setNota($nota);
        $this->projeto = $projeto;
        $this->usuario = $usuario;
        $this->data_criacao = $data_criacao ?? new DateTime();
<<<<<<< HEAD
        $this->curtiu = $curtiu;
    }

=======
    }


    


>>>>>>> 8899227164f21c7d1695d7c5513522e99c89740c
    public function getId(): int
    {
        return $this->id;
    }


    public function setNota(int $nota): void
    {
        if ($nota < 0 || $nota > 10) {
            throw new InvalidArgumentException(
                "A nota deve estar entre 0 e 10."
            );
        }

        $this->nota = $nota;
    }


    public function getNota(): int
    {
        return $this->nota;
    }


    public function setDataCriacao(DateTime $data_criacao): void
    {
        $this->data_criacao = $data_criacao;
    }


    public function getDataCriacao(): DateTime
    {
        return $this->data_criacao;
    }


    public function setProjeto(Projeto $projeto): void
    {
        $this->projeto = $projeto;
    }


    public function getProjeto(): Projeto
    {
        return $this->projeto;
    }


    public function setUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }


    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }
<<<<<<< HEAD

    public function curtir(): void
    {
        $this->curtiu = true;
    }


    public function tirarCurtida(): void
    {
        $this->curtiu = false;
    }

    public function getCurtida(): bool
    {
        return $this->curtiu;
    }
}
=======
}
>>>>>>> 8899227164f21c7d1695d7c5513522e99c89740c
