<?php

declare(strict_types=1);

namespace App\Core;

final class Resposta
{
    /** Envia JSON e encerra a requisição. */
    public static function json(array $dados, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function erro(string $mensagem, int $status = 400, array $erros = []): never
    {
        self::json(['ok' => false, 'mensagem' => $mensagem, 'erros' => $erros], $status);
    }
}
