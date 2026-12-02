<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Resposta;
use App\Core\Sessao;
use App\Models\Usuario;

final class AuthController
{
    private const MAX_TENTATIVAS = 5;
    private const BLOQUEIO_SEG = 60;

    public function __construct(private Usuario $usuarios = new Usuario())
    {
    }

    /** POST api/login.php */
    public function entrar(array $entrada): never
    {
        if (!Csrf::requisicaoValida()) {
            Resposta::erro('Sessão expirada. Recarregue a página e tente de novo.', 419);
        }

        Sessao::iniciar();
        $agora = time();

        // Freio simples contra tentativa de senha em sequência (por sessão).
        if (($_SESSION['login_bloqueado_ate'] ?? 0) > $agora) {
            $espera = $_SESSION['login_bloqueado_ate'] - $agora;
            Resposta::erro("Muitas tentativas. Espere {$espera} segundos e tente de novo.", 429);
        }

        $email = mb_strtolower(trim((string) ($entrada['email'] ?? '')));
        $senha = (string) ($entrada['senha'] ?? '');

        $conta = ($email !== '' && strlen($senha) <= 72) ? $this->usuarios->buscarParaLogin($email) : null;

        // Sem conta, gasta o mesmo tempo de um hash para a resposta não entregar se o e-mail existe.
        if ($conta === null) {
            password_hash($senha, PASSWORD_DEFAULT);
            $confere = false;
        } else {
            $confere = password_verify($senha, $conta['senha_hash']);
        }

        if ($conta === null || !$confere) {
            $_SESSION['login_falhas'] = ($_SESSION['login_falhas'] ?? 0) + 1;
            if ($_SESSION['login_falhas'] >= self::MAX_TENTATIVAS) {
                $_SESSION['login_falhas'] = 0;
                $_SESSION['login_bloqueado_ate'] = $agora + self::BLOQUEIO_SEG;
            }
            Resposta::erro('E-mail ou senha incorretos.', 401);
        }

        if (password_needs_rehash($conta['senha_hash'], PASSWORD_DEFAULT)) {
            $this->usuarios->atualizarSenhaHash($conta['id'], password_hash($senha, PASSWORD_DEFAULT));
        }

        Auth::entrar($conta['id']);
        unset($_SESSION['login_falhas'], $_SESSION['login_bloqueado_ate']);

        Resposta::json(['ok' => true, 'redirect' => 'home.php']);
    }

    /** POST logout.php (formulário com token CSRF) */
    public function sair(): never
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Csrf::requisicaoValida()) {
            Auth::sair();
        }

        header('Location: index.php');
        exit;
    }
}
