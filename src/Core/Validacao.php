<?php

declare(strict_types=1);

namespace App\Core;

/** Regras de validação reutilizáveis. Cada método devolve a mensagem de erro, ou null se estiver ok. */
final class Validacao
{
    /** DDDs que existem no Brasil. */
    private const DDDS = [
        11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 24, 27, 28,
        31, 32, 33, 34, 35, 37, 38, 41, 42, 43, 44, 45, 46, 47, 48, 49,
        51, 53, 54, 55, 61, 62, 63, 64, 65, 66, 67, 68, 69,
        71, 73, 74, 75, 77, 79, 81, 82, 83, 84, 85, 86, 87, 88, 89,
        91, 92, 93, 94, 95, 96, 97, 98, 99,
    ];

    /** Formato válido + o domínio do e-mail precisa existir (tem servidor de e-mail no DNS). */
    public static function email(string $email): ?string
    {
        $erro = 'Digite um e-mail válido.';

        if ($email === '' || mb_strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $erro;
        }

        $dominio = substr(strrchr($email, '@'), 1);
        if (!str_contains($dominio, '.')) {
            return $erro;
        }

        $ascii = function_exists('idn_to_ascii') ? (idn_to_ascii($dominio) ?: $dominio) : $dominio;
        if (!checkdnsrr($ascii . '.', 'MX') && !checkdnsrr($ascii . '.', 'A')) {
            return 'Não encontramos esse e-mail. Confira se digitou certo.';
        }

        return null;
    }

    /** Celular brasileiro: 11 dígitos, DDD existente, começando com 9 depois do DDD. Recebe só dígitos. */
    public static function celular(string $digitos): ?string
    {
        $erro = 'Digite um celular com DDD, por exemplo (11) 91234-5678.';

        if (!preg_match('/^\d{11}$/', $digitos)) {
            return $erro;
        }
        if (!in_array((int) substr($digitos, 0, 2), self::DDDS, true)) {
            return 'Esse DDD não existe.';
        }
        if ($digitos[2] !== '9' || preg_match('/^(\d)\1+$/', $digitos)) {
            return $erro;
        }

        return null;
    }

    /** Mínimo de 8 caracteres, 1 maiúscula, 1 minúscula e 1 caractere especial. */
    public static function senha(string $senha): ?string
    {
        if (strlen($senha) > 72) {
            return 'A senha pode ter no máximo 72 caracteres.';
        }

        $ok = mb_strlen($senha) >= 8
            && preg_match('/\p{Lu}/u', $senha)
            && preg_match('/\p{Ll}/u', $senha)
            && preg_match('/[^\p{L}\p{N}\s]/u', $senha);

        return $ok ? null : 'A senha precisa ter 8 caracteres ou mais, com 1 maiúscula, 1 minúscula e 1 caractere especial.';
    }

    /** Recebe só dígitos. */
    public static function cep(string $digitos): ?string
    {
        return preg_match('/^\d{8}$/', $digitos) ? null : 'Digite um CEP com 8 números.';
    }

    public static function soDigitos(?string $valor): string
    {
        return (string) preg_replace('/\D/', '', (string) $valor);
    }
}
