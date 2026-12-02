<?php

function responderDados(int $status, array $dados): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function responderMensagem(int $status, string $mensagem, ?bool $sucesso = null): never
{
    responderDados($status, [
        'sucesso' => $sucesso ?? ($status < 400),
        'mensagem' => $mensagem,
    ]);
}

function registrarAtividade(
    string $evento,
    ?int $usuarioId = null,
    ?string $tipoAlvo = null,
    ?int $idAlvo = null
): void {
    if (
        !preg_match('/\A[a-z_]{1,40}\z/', $evento) ||
        $tipoAlvo !== null && !preg_match('/\A[a-z_]{1,30}\z/', $tipoAlvo)
    ) {
        throw new InvalidArgumentException('Dados do registro de atividade inválidos.');
    }

    $registro = json_encode([
        'evento' => $evento,
        'usuario_id' => $usuarioId,
        'tipo_alvo' => $tipoAlvo,
        'id_alvo' => $idAlvo,
        'data' => date(DATE_ATOM),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($registro)) {
        error_log('[DevShare atividade] Falha ao serializar o registro.');
        return;
    }

    error_log('[DevShare atividade] ' . $registro);
}