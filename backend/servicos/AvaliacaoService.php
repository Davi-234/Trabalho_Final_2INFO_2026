<?php

require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../modelos/model.php';

class AvaliacaoService {
    private AvaliacaoDAO $avaliacaoDAO;

    public function __construct(AvaliacaoDAO $avaliacaoDAO)
    {
        $this->avaliacaoDAO = $avaliacaoDAO;
    }

    public function adicionar(Avaliacao $avaliacao): void
    {
        $this->conferirNota($avaliacao);
        if (!($this->avaliacaoDAO->adicionar($avaliacao))) {
            throw new RuntimeException('Não foi possível avaliar esse projeto.');
        }
    }

    public function salvar(Avaliacao $avaliacao): void
    {
        $this->conferirNota($avaliacao);
        if (!$this->avaliacaoDAO->salvar($avaliacao)) {
            throw new RuntimeException('Não foi possível salvar a avaliação.');
        }
    }

    public function buscar(int $id): ?Avaliacao
    {
        if ($id <= 0) return null;
        $saida = $this->avaliacaoDAO->buscar($id);
        return $saida;
    }

    public function atualizar(
        int $id,
        Avaliacao $avaliacao
    ): void {
        $this->conferirNota($avaliacao);
        if (!($this->avaliacaoDAO->atualizar($id, $avaliacao))) {
            throw new RuntimeException('Não foi possível atualizar essa avaliação.');
        }
    }

    public function apagar(Avaliacao $avaliacao): void
    {
        $this->avaliacaoDAO->apagar($avaliacao->pegarId());
    }

    public function listarAvaliacoesDoProjeto(int $identificador_proj): ?array
    {
        if ($identificador_proj <= 0) {
            throw new InvalidArgumentException('ID de projeto inválido.');
        }
        return $this->avaliacaoDAO->listarAvaliacoesDoProjeto($identificador_proj) ?? [];
    }

    private function conferirNota(Avaliacao $avaliacao): void
    {
        if ($avaliacao->pegarNota() < 1 || $avaliacao->pegarNota() > 5) {
            throw new InvalidArgumentException('A nota deve estar entre 1 e 5.');
        }
    }
}
?>
