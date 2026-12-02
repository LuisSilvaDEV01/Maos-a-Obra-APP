<?php
/**
 * Histórico — versão PRESTADOR: serviços que eu prestei.
 *
 * @var array  $usuario
 * @var string $papel
 * @var array  $servicos
 */
$titulo = 'Serviços prestados — Mãos à Obra';
$descricao = 'Os serviços que você já fez.';

$rotuloOutro = 'Cliente';
$vazioTitulo = 'Você ainda não prestou nenhum serviço.';
$vazioTexto = 'Quando um cliente contratar você, o serviço aparece aqui.';
$vazioLink = ['home.php', 'Ver clientes perto de mim'];

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container app-estreito">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Serviços prestados</h1>
            <p class="app-saudacao__sub">Seu histórico de trabalho aqui na Mãos à Obra.</p>
        </header>

        <?php require __DIR__ . '/../partials/servicos-lista.php'; ?>
    </div>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
