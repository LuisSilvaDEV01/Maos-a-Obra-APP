<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Usuario;

/** Login/logout por sessão. A sessão guarda só o id; o resto vem do banco a cada requisição. */
final class Auth
{
    private const CHAVE = 'usuario_id';

    /** @var array<string, mixed>|null|false false = ainda não carregado */
    private static array|null|false $cache = false;

    /** Marca o usuário como logado (e troca o id da sessão contra fixação de sessão). */
    public static function entrar(int $usuarioId): void
    {
        Sessao::iniciar();
        session_regenerate_id(true);
        $_SESSION[self::CHAVE] = $usuarioId;
        self::$cache = false;
    }

    public static function sair(): void
    {
        Sessao::destruir();
        self::$cache = false;
    }

    public static function logado(): bool
    {
        return self::usuario() !== null;
    }

    /** @return array<string, mixed>|null usuário completo (com endereço e dados de prestador) */
    public static function usuario(): ?array
    {
        if (self::$cache !== false) {
            return self::$cache;
        }

        Sessao::iniciar();
        $id = $_SESSION[self::CHAVE] ?? null;
        $usuario = is_int($id) ? (new Usuario())->buscarPorId($id) : null;

        // Sessão apontando para usuário que não existe mais: derruba.
        if ($id !== null && $usuario === null) {
            unset($_SESSION[self::CHAVE]);
        }

        return self::$cache = $usuario;
    }

    /** Para páginas: quem não está logado vai para o login. */
    public static function exigir(): array
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            header('Location: login.php');
            exit;
        }

        return $usuario;
    }

    /** Para APIs: quem não está logado recebe 401 em JSON. */
    public static function exigirApi(): array
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            Resposta::erro('Sua sessão acabou. Entre de novo.', 401);
        }

        return $usuario;
    }

    /** Para páginas de visitante (index, cadastro, login): quem já está logado vai para a Home. */
    public static function apenasVisitante(): void
    {
        if (self::logado()) {
            header('Location: home.php');
            exit;
        }
    }
}
