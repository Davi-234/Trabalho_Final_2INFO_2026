<?php

require_once __DIR__ . "/Enumeracoes.php";
require_once __DIR__ . "/Denunciado.php";
require_once __DIR__ . "/Usuario.php";

class Denuncia
{
    private ?int $id;
    private string $motivo;
    private DateTime $data;
    private StatusDenuncia $status;
    private ?Usuario $denunciante;
    private Denunciado $denunciado;


    public function __construct(
        string $motivo,
        ?Usuario $denunciante,
        Denunciado $denunciado,
        ?DateTime $data = null,
        ?StatusDenuncia $status = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->motivo = $motivo;
        $this->denunciante = $denunciante;
        $this->denunciado = $denunciado;
        $this->data = $data ?? new DateTime();
        $this->status = $status ?? StatusDenuncia::PENDENTE;
    }


    


    public function pegarId(): int
    {
        return $this->id;
    }


    public function mudarMotivo(string $motivo): void
    {
        $this->motivo = $motivo;
    }


    public function pegarMotivo(): string
    {
        return $this->motivo;
    }


    public function mudarData(DateTime $data): void
    {
        $this->data = $data;
    }


    public function pegarData(): DateTime
    {
        return $this->data;
    }


    public function mudarStatus(StatusDenuncia $status): void
    {
        $this->status = $status;
    }


    public function pegarStatus(): StatusDenuncia
    {
        return $this->status;
    }


    public function mudarDenunciante(?Usuario $denunciante): void
    {
        $this->denunciante = $denunciante;
    }


    public function pegarDenunciante(): ?Usuario
    {
        return $this->denunciante;
    }


    public function mudarDenunciado(Denunciado $denunciado): void
    {
        $this->denunciado = $denunciado;
    }


    public function pegarDenunciado(): Denunciado
    {
        return $this->denunciado;
    }


    public function mostrarTexto(): string
    {
        $denunciante = $this->denunciante !== null
            ? $this->denunciante->mostrarTexto()
            : "um usuário não identificado";

        return "A denúncia foi feita pelo " .
            $denunciante .
            ", direcionada ao " .
            $this->denunciado->mostrarTexto() .
            ", em " .
            $this->data->format("d/m/Y H:i:s") .
            "; em decorrência do motivo: " .
            $this->motivo;
    }
}
