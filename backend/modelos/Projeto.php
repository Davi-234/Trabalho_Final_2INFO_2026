<?php

require_once __DIR__ . "/Enumeracoes.php";
require_once __DIR__ . "/Denunciado.php";
require_once __DIR__ . "/Usuario.php";
require_once __DIR__ . "/Tag.php";
require_once __DIR__ . "/Tecnologia.php";

class Projeto extends Denunciado
{
    private ?int $id;
    private Usuario $dono;
    private string $titulo;
    private string $descricao;
    private int $views;
    private array $tecnologias;
    private array $tags;
    private bool $visibilidade;
    private DateTime $data_criacao;
    private DateTime $data_atualizacao;
    private ?string $imagem_projeto;
    private string $link_repositorio;
    private StatusProjeto $status;
    private NivelProjeto $nivel;

    public function __construct(
        string $titulo,
        string $descricao,
        string $link_repositorio,
        bool $visibilidade,
        Usuario $dono,
        DateTime $data_criacao,
        StatusProjeto $status,
        NivelProjeto $nivel,
        ?string $imagem_projeto = null,
        array $tecnologias = [],
        array $tags = [],
        ?int $id = null
    ) {
        $this->id = $id;
        $this->titulo = $titulo;
        $this->descricao = $descricao;
        $this->link_repositorio = $link_repositorio;
        $this->visibilidade = $visibilidade;
        $this->dono = $dono;
        $this->data_criacao = $data_criacao;
        $this->data_atualizacao = $data_criacao;
        $this->status = $status;
        $this->nivel = $nivel;
        $this->imagem_projeto = $imagem_projeto;

        $this->views = 0;
        $this->tecnologias = $tecnologias;
        $this->tags = $tags;
    }

    public function pegarId(): int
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


    public function mudarTitulo(string $titulo): void
    {
        $this->titulo = $titulo;
    }


    public function pegarTitulo(): string
    {
        return $this->titulo;
    }


    public function mudarDescricao(string $descricao): void
    {
        $this->descricao = $descricao;
    }


    public function pegarDescricao(): string
    {
        return $this->descricao;
    }


    public function aumentarVisualizacoes(): void
    {
        $this->views++;
    }


    public function diminuirVisualizacoes(): void
    {
        if ($this->views > 0) {
            $this->views--;
        }
    }


    public function mudarVisualizacoes(int $views): void
    {
        $this->views = $views;
    }


    public function pegarVisualizacoes(): int
    {
        return $this->views;
    }


    public function mudarTecnologias(array $tecnologias): void
    {
        $this->tecnologias = $tecnologias;
    }


    public function pegarTecnologias(): array
    {
        return $this->tecnologias;
    }


    public function adicionarTecnologia(Tecnologia $tecnologia): void
    {
        $this->tecnologias[] = $tecnologia;
    }


    public function mudarTags(array $tags): void
    {
        $this->tags = $tags;
    }


    public function pegarTags(): array
    {
        return $this->tags;
    }


    public function adicionarTag(Tag $tag): void
    {
        $this->tags[] = $tag;
    }


    public function tornarPublico(): void
    {
        $this->visibilidade = true;
    }


    public function tornarPrivado(): void
    {
        $this->visibilidade = false;
    }


    public function ehPublico(): bool
    {
        return $this->visibilidade;
    }


    public function mudarDataCriacao(DateTime $data_criacao): void
    {
        $this->data_criacao = $data_criacao;
    }


    public function pegarDataCriacao(): DateTime
    {
        return $this->data_criacao;
    }


    public function mudarDataAtualizacao(DateTime $data_atualizacao): void
    {
        $this->data_atualizacao = $data_atualizacao;
    }


    public function pegarDataAtualizacao(): DateTime
    {
        return $this->data_atualizacao;
    }


    public function atualizarDataAtualizacao(): void
    {
        $this->data_atualizacao = new DateTime();
    }


    public function mudarImagemDoProjeto(?string $imagem_projeto): void
    {
        $this->imagem_projeto = $imagem_projeto;
    }


    public function pegarImagemDoProjeto(): ?string
    {
        return $this->imagem_projeto;
    }


    public function mudarLinkRepositorio(string $link_repositorio): void
    {
        $this->link_repositorio = $link_repositorio;
    }


    public function pegarLinkRepositorio(): string
    {
        return $this->link_repositorio;
    }


    public function mudarStatus(StatusProjeto $status): void
    {
        $this->status = $status;
    }


    public function pegarStatus(): StatusProjeto
    {
        return $this->status;
    }


    public function mudarNivel(NivelProjeto $nivel): void
    {
        $this->nivel = $nivel;
    }


    public function pegarNivel(): NivelProjeto
    {
        return $this->nivel;
    }


    public function mostrarTexto(): string
    {
        return "Projeto: " .
            $this->titulo .
            ", dono: " .
            $this->dono->pegarNome() .
            ", descrição: " .
            $this->descricao .
            ", status: " .
            $this->status->name .
            ", nível: " .
            $this->nivel->name;
    }
}
