<?php
/**
 * Pagamentos — versão CONTRATANTE: cartões para pagar os profissionais online.
 *
 * @var array  $usuario
 * @var string $papel
 * @var int    $maximo
 */
$titulo = 'Pagamentos — Mãos à Obra';
$descricao = 'Salve um cartão de crédito ou débito para pagar online.';

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container app-estreito">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Pagamentos</h1>
            <p class="app-saudacao__sub">Salve um cartão de crédito ou débito para pagar o profissional pelo app.</p>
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
