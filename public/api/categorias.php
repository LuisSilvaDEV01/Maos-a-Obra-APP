<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Controllers\CadastroController;
use App\Core\Resposta;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Resposta::erro('Método não permitido.', 405);
}

try {
    (new CadastroController())->categorias();
} catch (Throwable $e) {
    error_log($e->getMessage());
    Resposta::erro('Não deu para carregar agora. Tente de novo.', 500);
}
