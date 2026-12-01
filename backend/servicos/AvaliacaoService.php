<?php

require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../modelos/model.php';

class AvaliacaoService {
    private AvaliacaoDAO $avaliacaoDAO;

    public function __construct(AvaliacaoDAO $avaliacaoDAO)
    {
        $this->avaliacaoDAO = $avaliacaoDAO;
    }

    public function add(Avaliacao $avaliacao): void
    {
        $this->validarNota($avaliacao);
        if (!($this->avaliacaoDAO->add($avaliacao))) {
            throw new RuntimeException('Não foi possível avaliar esse projeto.');
        }
    }

    public function salvar(Avaliacao $avaliacao): void
    {
        $this->validarNota($avaliacao);
        if (!$this->avaliacaoDAO->salvar($avaliacao)) {
            throw new RuntimeException('Não foi possível salvar a avaliação.');
        }
    }

    public function get(int $id): ?Avaliacao
    {
        if ($id <= 0) return null;
        $saida = $this->avaliacaoDAO->get($id);
        return $saida;
    }

    public function update(
        int $id,
        Avaliacao $avaliacao
    ): void {
        $this->validarNota($avaliacao);
        if (!($this->avaliacaoDAO->update($id, $avaliacao))) {
            throw new RuntimeException('Não foi possível atualizar essa avaliação.');
        }
    }

    public function remove(Avaliacao $avaliacao): void
    {
        $this->avaliacaoDAO->remove($avaliacao->getId());
    }

    public function getTodasProjeto(int $identificador_proj): ?array
    {
        if ($identificador_proj <= 0) {
            throw new InvalidArgumentException('ID de projeto inválido.');
        }
        return $this->avaliacaoDAO->getTodasProjeto($identificador_proj) ?? [];
    }

    private function validarNota(Avaliacao $avaliacao): void
    {
        if ($avaliacao->getNota() < 1 || $avaliacao->getNota() > 5) {
            throw new InvalidArgumentException('A nota deve estar entre 1 e 5.');
        }
    }
}
?>
