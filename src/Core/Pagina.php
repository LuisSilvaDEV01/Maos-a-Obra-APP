<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Páginas logadas têm sempre duas versões: views/cliente/<nome>.php e views/prestador/<nome>.php.
 * Esta classe exige login e escolhe a versão certa pelo tipo do usuário.
 */
final class Pagina
{
    private const PAPEIS = ['cliente', 'prestador'];

    /** @param array<string, mixed> $dados variáveis extras para a view */
    public static function renderizar(string $nome, array $dados = []): never
    {
        $usuario = Auth::exigir();
        $papel = $usuario['tipo'];

        if (!in_array($papel, self::PAPEIS, true) || !preg_match('/^[a-z]+$/', $nome)) {
            http_response_code(500);
            exit('Tipo de conta inválido.');
        }

        $arquivo = __DIR__ . "/../../views/{$papel}/{$nome}.php";
        if (!is_file($arquivo)) {
            http_response_code(404);
            exit('Página não encontrada.');
        }

        // Toda view logada recebe $usuario e $papel ('cliente' | 'prestador').
        extract(['usuario' => $usuario, 'papel' => $papel] + $dados, EXTR_SKIP);
        require $arquivo;
        exit;
    }
}
