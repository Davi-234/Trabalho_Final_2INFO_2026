<?php

require_once __DIR__ . '/Enumeracoes.php';
require_once __DIR__ . '/Denunciado.php';

class Usuario extends Denunciado
{
    private ?int $id;
    private string $nome;
    private string $email;
    private string $senha;
    private ?string $perfilGithub;
    private ?string $perfilLinkedin;
    private ?string $perfilLattes;
    private ?string $fotoPerfil;
    private NivelUsuario $tipo;
    private bool $emailConfirmado;

    public function __construct(
        string $nome,
        string $email,
        string $senha,
        ?string $perfil_github = null,
        ?string $perfil_linkedin = null,
        ?string $perfil_lattes = null,
        ?int $id = null,
        ?string $foto_perfil = null,
        bool $email_confirmado = true
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->email = $email;
        $this->senha = $senha;
        $this->perfilGithub = $perfil_github;
        $this->perfilLinkedin = $perfil_linkedin;
        $this->perfilLattes = $perfil_lattes;
        $this->fotoPerfil = $foto_perfil;
        $this->tipo = NivelUsuario::COMUM;
        $this->emailConfirmado = $email_confirmado;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setSenha(string $senha): void
    {
        $this->senha = $senha;
    }

    public function getSenha(): string
    {
        return $this->senha;
    }

    public function setPerfilGithub(?string $perfilGithub): void
    {
        $this->perfilGithub = $perfilGithub;
    }

    public function getPerfilGithub(): ?string
    {
        return $this->perfilGithub;
    }

    public function setPerfilLinkedin(?string $perfilLinkedin): void
    {
        $this->perfilLinkedin = $perfilLinkedin;
    }

    public function getPerfilLinkedin(): ?string
    {
        return $this->perfilLinkedin;
    }

    public function setPerfilLattes(?string $perfilLattes): void
    {
        $this->perfilLattes = $perfilLattes;
    }

    public function getPerfilLattes(): ?string
    {
        return $this->perfilLattes;
    }

    public function setFotoPerfil(?string $foto_perfil): void
    {
        $this->fotoPerfil = $foto_perfil;
    }

    public function getFotoPerfil(): ?string
    {
        return $this->fotoPerfil;
    }

    public function setTipo(NivelUsuario $tipo): void
    {
        $this->tipo = $tipo;
    }

    public function getTipo(): NivelUsuario
    {
        return $this->tipo;
    }

    public function emailConfirmado(): bool
    {
        return $this->emailConfirmado;
    }

    public function setEmailConfirmado(bool $emailConfirmado): void
    {
        $this->emailConfirmado = $emailConfirmado;
    }

    public function toString(): string
    {
        return "Usuário {$this->nome}, email: {$this->email}";
    }
}
