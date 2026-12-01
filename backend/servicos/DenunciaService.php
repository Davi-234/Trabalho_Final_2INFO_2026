<?php

require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../modelos/model.php';

class DenunciaService
{
    private DenunciaDAO $denunciaDAO;

    public function __construct(DenunciaDAO $denunciaDAO)
    {
        $this->denunciaDAO = $denunciaDAO;
    }

    public function adicionar(Denuncia $denuncia): void
    {
        if (!$denuncia->pegarMotivo()) return;
        if (!($this->denunciaDAO->adicionar($denuncia))) {
            throw new RuntimeException('Não foi possível denunciar.');
        }
    }

    public function buscar(int $id): ?Denuncia
    {
        if ($id <= 0) return null;
        return $this->denunciaDAO->buscar($id);
    }

    public function atualizar(
        int $id,
        Denuncia $denuncia
    ): void {
        if (!$denuncia->pegarMotivo()) return;
        if (!($this->denunciaDAO->atualizar($id, $denuncia))) {
            throw new RuntimeException('Não foi possível atualizar essa denúncia.');
        }
    }

    public function apagar(Denuncia $denuncia): void
    {
        $this->denunciaDAO->apagar($denuncia->pegarId());
    }
}
