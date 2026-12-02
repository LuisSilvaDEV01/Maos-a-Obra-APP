<?php

declare(strict_types=1);

namespace App\Core;

final class Texto
{
    private const ACENTOS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
    ];

    /** Minúsculas, sem acento e sem espaços repetidos — para comparar nomes de cidade. */
    public static function normalizar(string $texto): string
    {
        $texto = strtr(mb_strtolower(trim($texto)), self::ACENTOS);

        return (string) preg_replace('/\s+/', ' ', $texto);
    }

    /** Nome para exibir a outras pessoas: primeiro nome + inicial do último ("Carlos Batista" → "Carlos B."). */
    public static function nomePublico(string $nomeCompleto): string
    {
        $partes = preg_split('/\s+/', trim($nomeCompleto)) ?: [];
        if (count($partes) < 2) {
            return $partes[0] ?? '';
        }

        return $partes[0] . ' ' . mb_strtoupper(mb_substr(end($partes), 0, 1)) . '.';
    }
}
