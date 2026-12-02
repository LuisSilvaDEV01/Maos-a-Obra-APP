<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

\App\Core\Auth::apenasVisitante();

require __DIR__ . '/../views/cadastro.php';
