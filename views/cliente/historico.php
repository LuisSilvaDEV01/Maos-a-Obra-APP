<?php
/**
 * Histórico — versão CONTRATANTE: serviços que eu contratei.
 *
 * @var array  $usuario
 * @var string $papel
 * @var array  $servicos
 */
$titulo = 'Meus pedidos — Mãos à Obra';
$descricao = 'Os serviços que você contratou.';

$rotuloOutro = 'Profissional';
$vazioTitulo = 'Você ainda não contratou nenhum serviço.';
$vazioTexto = 'Ache um profissional perto de você e peça seu primeiro orçamento.';
$vazioLink = ['home.php', 'Encontrar profissional'];

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container app-estreito">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Meus pedidos</h1>
            <p class="app-saudacao__sub">Os últimos serviços que você contratou.</p>
        </header>

        <?php require __DIR__ . '/../partials/servicos-lista.php'; ?>
    </div>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
