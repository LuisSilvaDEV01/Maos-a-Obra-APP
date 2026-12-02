<?php
use App\Core\Csrf;

$titulo = 'Entrar — Mãos à Obra';
$descricao = 'Entre na sua conta do Mãos à Obra.';

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>

<main class="cadastro">
    <div class="container">
        <div class="cadastro__wrap" style="max-width: 460px;">
            <a href="index.php" class="cadastro__voltar">← Voltar</a>

            <div class="cadastro__card">
                <h1 class="cadastro__titulo">Entrar</h1>
                <p class="cadastro__sub">Que bom ter você de volta.</p>

                <div class="alert alert-danger d-none" role="alert" id="form-alerta"></div>

                <form id="form-login" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="email" class="form-label">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email" autocomplete="email" required maxlength="160" data-msg="Digite seu e-mail.">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <label for="senha" class="form-label">Senha</label>
                            <input type="password" class="form-control" id="senha" name="senha" autocomplete="current-password" required maxlength="72" data-msg="Digite sua senha.">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-4" id="btn-entrar">
                        <span class="btn-entrar__texto">Entrar</span>
                        <span class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
                    </button>
                </form>

                <p class="text-center mt-4 mb-0">
                    Ainda não tem conta? <a href="cadastro.php">Criar conta</a>
                </p>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="assets/js/comum.js"></script>
<script src="assets/js/login.js"></script>
</body>
</html>
