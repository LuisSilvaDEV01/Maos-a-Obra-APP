<?php
use App\Core\Csrf;
use App\Core\Texto;

/**
 * Navegação das páginas logadas. Os rótulos mudam conforme o papel.
 *
 * @var string $papel   'cliente' | 'prestador'
 * @var array  $usuario
 * @var string $secao   home | perfil | historico | pagamentos
 */
$ehPrestador = $papel === 'prestador';

$links = $ehPrestador
    ? [
        'home'       => ['home.php', 'Meu painel'],
        'historico'  => ['historico.php', 'Serviços prestados'],
        'pagamentos' => ['pagamentos.php', 'Cartões'],
        'perfil'     => ['perfil.php', 'Meu perfil'],
    ]
    : [
        'home'       => ['home.php', 'Encontrar profissional'],
        'historico'  => ['historico.php', 'Meus pedidos'],
        'pagamentos' => ['pagamentos.php', 'Pagamentos'],
        'perfil'     => ['perfil.php', 'Meu perfil'],
    ];
?>
<header class="mo-nav app-nav">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="home.php" class="mo-nav__logo" aria-label="Mãos à Obra — Home">
            <img src="assets/img/logo.png" alt="Mãos à Obra" class="logo-light" width="104" height="42">
            <img src="assets/img/logo-white.png" alt="Mãos à Obra" class="logo-dark" width="104" height="42">
        </a>

        <div class="d-flex align-items-center gap-2 gap-sm-3">
            <span class="papel-badge papel-badge--<?= $papel ?>">
                <?= $ehPrestador ? 'Prestador' : 'Contratante' ?>
            </span>
            <span class="app-nav__nome d-none d-md-inline"><?= htmlspecialchars(Texto::nomePublico($usuario['nome'])) ?></span>

            <button type="button" class="btn-tema" id="btn-tema" aria-label="Alternar entre tema claro e escuro">
                <svg class="icone-lua" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                <svg class="icone-sol" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>

            <form action="logout.php" method="post" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <button type="submit" class="btn btn-outline-primary btn-sm">Sair</button>
            </form>
        </div>
    </div>

    <nav class="app-nav__links" aria-label="Menu principal">
        <div class="container">
            <ul>
                <?php foreach ($links as $chave => [$href, $rotulo]): ?>
                    <li>
                        <a href="<?= $href ?>" <?= $secao === $chave ? 'class="is-on" aria-current="page"' : '' ?>><?= $rotulo ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
</header>
