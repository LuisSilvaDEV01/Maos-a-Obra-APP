<?php

declare(strict_types=1);

// Autoload simples: App\Foo\Bar  ->  src/Foo/Bar.php
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'App\\';
    if (strncmp($classe, $prefixo, strlen($prefixo)) !== 0) {
        return;
    }
    $arquivo = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

date_default_timezone_set('America/Sao_Paulo');
