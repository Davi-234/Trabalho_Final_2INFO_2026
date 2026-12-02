<?php

require_once __DIR__ . "/Denunciado.php";
require_once __DIR__ . "/Usuario.php";
require_once __DIR__ . "/Projeto.php";

class Comentario extends Denunciado
{
    private ?int $id;
    private Usuario $dono;
    private string $conteudo;
    private DateTime $data_postagem;
    private array $filhos;
    private ?Comentario $pai;
    private Projeto $projeto;


    public function __construct(
        Usuario $dono,
        string $conteudo,
        Projeto $projeto,
        ?Comentario $pai = null,
        ?DateTime $data_postagem = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->dono = $dono;
        $this->conteudo = $conteudo;
        $this->projeto = $projeto;
        $this->pai = $pai;
        $this->data_postagem = $data_postagem ?? new DateTime();
        $this->filhos = [];
    }

<<<<<<< HEAD
    public function getId(): int
=======

    


    public function pegarId(): int
>>>>>>> origin/joao-feature
    {
        return $this->id;
    }


    public function mudarDono(Usuario $dono): void
    {
        $this->dono = $dono;
    }


    public function pegarDono(): Usuario
    {
        return $this->dono;
    }


    public function mudarConteudo(string $conteudo): void
    {
        $this->conteudo = $conteudo;
    }


    public function pegarConteudo(): string
    {
        return $this->conteudo;
    }


    public function mudarDataPostagem(DateTime $data_postagem): void
    {
        $this->data_postagem = $data_postagem;
    }


    public function pegarDataPostagem(): DateTime
    {
        return $this->data_postagem;
    }


    public function mudarFilhos(array $filhos): void
    {
        $this->filhos = $filhos;
    }


    public function pegarFilhos(): array
    {
        return $this->filhos;
    }


    public function adicionarFilho(Comentario $comentario): void
    {
        $this->filhos[] = $comentario;
    }


    public function mudarPai(?Comentario $pai): void
    {
        $this->pai = $pai;
    }


    public function pegarPai(): ?Comentario
    {
        return $this->pai;
    }


    public function mudarProjeto(Projeto $projeto): void
    {
        $this->projeto = $projeto;
    }


    public function pegarProjeto(): Projeto
    {
        return $this->projeto;
    }


    public function mostrarTexto(): string
    {
        return "Comentário de " .
            $this->dono->pegarNome() .
            ": " .
            $this->conteudo .
            ", publicado em " .
            $this->data_postagem->format("d/m/Y H:i:s");
    }
}
