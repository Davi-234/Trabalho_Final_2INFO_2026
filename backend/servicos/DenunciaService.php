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

    public function add(Denuncia $denuncia): void
    {
        if (!$denuncia->getMotivo()) return;
        if (!($this->denunciaDAO->add($denuncia))) {
            throw new RuntimeException('Não foi possível denunciar.');
        }
    }

    public function get(int $id): ?Denuncia
    {
        if ($id <= 0) return null;
        return $this->denunciaDAO->get($id);
    }

    public function update(
        int $id,
        Denuncia $denuncia
    ): void {
        if (!$denuncia->getMotivo()) return;
        if (!($this->denunciaDAO->update($id, $denuncia))) {
            throw new RuntimeException('Não foi possível atualizar essa denúncia.');
        }
    }

    public function remove(Denuncia $denuncia): void
    {
        $this->denunciaDAO->remove($denuncia->getId());
    }
}
