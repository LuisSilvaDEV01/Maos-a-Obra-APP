<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Controllers\LocalizacaoController;
use App\Core\Resposta;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Resposta::erro('Método não permitido.', 405);
}

try {
    (new LocalizacaoController())->reverso((string) ($_GET['lat'] ?? ''), (string) ($_GET['lng'] ?? ''));
} catch (Throwable $e) {
    error_log($e->getMessage());
    Resposta::erro('Deu um problema do nosso lado. Tente de novo em instantes.', 500);
}
