<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\Resposta;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { Resposta::erro('Método não permitido.', 405); }
    (new \App\Controllers\PerfilController())->atualizar($_POST);
} catch (Throwable $e) {
    error_log($e->getMessage());
    Resposta::erro('Deu um problema do nosso lado. Tente de novo em instantes.', 500);
}
