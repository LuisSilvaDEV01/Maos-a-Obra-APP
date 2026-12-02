<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\Resposta;

try {
    $c = new \App\Controllers\CartaoController();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') { $c->listar(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { $c->acao($_POST); }
    Resposta::erro('Método não permitido.', 405);
} catch (Throwable $e) {
    error_log($e->getMessage());
    Resposta::erro('Deu um problema do nosso lado. Tente de novo em instantes.', 500);
}
