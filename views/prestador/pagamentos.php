<?php
/**
 * Pagamentos — versão PRESTADOR: cartões salvos na conta (uso a definir com a plataforma).
 *
 * @var array  $usuario
 * @var string $papel
 * @var int    $maximo
 */
$titulo = 'Cartões — Mãos à Obra';
$descricao = 'Salve um cartão de crédito ou débito na sua conta.';

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container app-estreito">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Cartões</h1>
            <p class="app-saudacao__sub">Deixe um cartão de crédito ou débito salvo na sua conta para pagamentos online.</p>
        </header>

        <?php require __DIR__ . '/../partials/cartoes.php'; ?>
    </div>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="assets/js/comum.js"></script>
<script src="assets/js/pagamentos.js"></script>
</body>
</html>
