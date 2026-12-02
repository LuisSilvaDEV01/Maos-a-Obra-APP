<?php
/**
 * Perfil — versão CONTRATANTE: nome, celular e endereço.
 *
 * @var array  $usuario
 * @var string $papel
 */
$titulo = 'Meu perfil — Mãos à Obra';
$descricao = 'Edite seus dados e seu endereço.';

$tel = (string) $usuario['telefone'];
$telefoneMascarado = strlen($tel) === 11 ? sprintf('(%s) %s-%s', substr($tel, 0, 2), substr($tel, 2, 5), substr($tel, 7)) : $tel;
$cep = (string) $usuario['cep'];
$endereco = ['cep' => strlen($cep) === 8 ? substr($cep, 0, 5) . '-' . substr($cep, 5) : $cep] + $usuario;

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container app-estreito">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Meu perfil</h1>
            <p class="app-saudacao__sub">Mantenha seus dados em dia para os profissionais acharem você.</p>
        </header>

        <div class="alert alert-danger d-none" role="alert" id="form-alerta"></div>
        <div class="alert alert-success d-none" role="status" id="form-sucesso"></div>

        <form id="form-perfil" class="app-form" novalidate autocomplete="on">
            <section aria-labelledby="h-dados">
                <h2 class="app-secao__titulo" id="h-dados">Seus dados</h2>

                <div class="row g-3">
                    <div class="col-12">
                        <label for="nome" class="form-label">Nome completo</label>
                        <input type="text" class="form-control" id="nome" name="nome" autocomplete="name" required minlength="3" maxlength="120" value="<?= htmlspecialchars($usuario['nome']) ?>" data-msg="Digite seu nome completo.">
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="col-md-7">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" value="<?= htmlspecialchars($usuario['email']) ?>" readonly aria-describedby="email-ajuda">
                        <div class="form-text" id="email-ajuda">O e-mail é o seu login e não muda por aqui.</div>
                    </div>

                    <div class="col-md-5">
                        <label for="telefone" class="form-label">Celular (WhatsApp)</label>
                        <input type="tel" class="form-control tnum" id="telefone" name="telefone" autocomplete="tel-national" inputmode="numeric" required value="<?= htmlspecialchars($telefoneMascarado) ?>" data-msg="Digite um celular com DDD, por exemplo (11) 91234-5678.">
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
            </section>

            <section aria-labelledby="h-local">
                <h2 class="app-secao__titulo" id="h-local">Seu endereço</h2>
                <p class="app-secao__sub">É a partir dele que mostramos profissionais perto de você.</p>

                <?php require __DIR__ . '/../partials/campos-endereco.php'; ?>
            </section>

            <div class="app-form__acoes">
                <button type="submit" class="btn btn-primary btn-lg" id="btn-salvar">
                    <span class="btn-salvar__texto">Salvar alterações</span>
                    <span class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="assets/js/comum.js"></script>
<script src="assets/js/perfil.js"></script>
</body>
</html>
