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

    public function mudarEmail(string $email): void
    {
        $this->email = $email;
    }

    public function pegarEmail(): string
    {
        return $this->email;
    }

    public function mudarSenha(string $senha): void
    {
        $this->senha = $senha;
    }

    public function pegarSenha(): string
    {
        return $this->senha;
    }

    public function mudarPerfilGithub(?string $perfilGithub): void
    {
        $this->perfilGithub = $perfilGithub;
    }

    public function pegarPerfilGithub(): ?string
    {
<<<<<<< HEAD
        return $this->perfil_github ?? "Não cadastrou";
=======
        return $this->perfilGithub;
>>>>>>> origin/joao-feature
    }

    public function mudarPerfilLinkedin(?string $perfilLinkedin): void
    {
        $this->perfilLinkedin = $perfilLinkedin;
    }

    public function pegarPerfilLinkedin(): ?string
    {
<<<<<<< HEAD
        return $this->perfil_linkedin ?? "Não cadastrou";
=======
        return $this->perfilLinkedin;
>>>>>>> origin/joao-feature
    }

    public function mudarPerfilLattes(?string $perfilLattes): void
    {
        $this->perfilLattes = $perfilLattes;
    }

    public function pegarPerfilLattes(): ?string
    {
<<<<<<< HEAD
        return $this->perfil_lattes ?? "Não cadastrou";
=======
        return $this->perfilLattes;
>>>>>>> origin/joao-feature
    }

    public function mudarFotoPerfil(?string $foto_perfil): void
    {
        $this->fotoPerfil = $foto_perfil;
    }

    public function pegarFotoPerfil(): ?string
    {
        return $this->fotoPerfil;
    }

    public function mudarTipo(NivelUsuario $tipo): void
    {
        $this->tipo = $tipo;
    }

    public function pegarTipo(): NivelUsuario
    {
        return $this->tipo;
    }

    public function emailConfirmado(): bool
    {
        return $this->emailConfirmado;
    }

    public function mudarEmailConfirmado(bool $emailConfirmado): void
    {
        $this->emailConfirmado = $emailConfirmado;
    }

    public function mostrarTexto(): string
    {
        return "Usuário {$this->nome}, email: {$this->email}";
    }
}
