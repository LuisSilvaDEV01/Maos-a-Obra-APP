<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static ?array $dados = null;

    /** Lê com notação de ponto: Config::get('http.timeout'). config.local.php sobrescreve config.php. */
    public static function get(string $chave, mixed $padrao = null): mixed
    {
        if (self::$dados === null) {
            self::$dados = require __DIR__ . '/../../config/config.php';

            $local = __DIR__ . '/../../config/config.local.php';
            if (is_file($local)) {
                self::$dados = array_replace_recursive(self::$dados, require $local);
            }
        }

        $valor = self::$dados;
        foreach (explode('.', $chave) as $parte) {
            if (!is_array($valor) || !array_key_exists($parte, $valor)) {
                return $padrao;
            }
            $valor = $valor[$parte];
        }

        return $valor;
    }
}
