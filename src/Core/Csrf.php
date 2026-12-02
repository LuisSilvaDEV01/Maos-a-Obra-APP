<?php

declare(strict_types=1);

namespace App\Core;

/** Token anti-CSRF guardado na sessão e conferido em todo POST (campo `csrf_token` ou cabeçalho X-CSRF-Token). */
final class Csrf
{
    private const CHAVE = 'csrf_token';

    public static function token(): string
    {
        Sessao::iniciar();
        if (empty($_SESSION[self::CHAVE])) {
            $_SESSION[self::CHAVE] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CHAVE];
    }

    public static function valido(?string $enviado): bool
    {
        Sessao::iniciar();
        $esperado = $_SESSION[self::CHAVE] ?? '';
        return $esperado !== '' && is_string($enviado) && hash_equals($esperado, $enviado);
    }

    /** Confere o token que veio na requisição atual (corpo ou cabeçalho). */
    public static function requisicaoValida(): bool
    {
        $enviado = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        return self::valido(is_string($enviado) ? $enviado : null);
    }
}
