<?php
use App\Core\Csrf;

$tipo = ($_GET['tipo'] ?? '') === 'prestador' ? 'prestador' : 'cliente';
$ehPrestador = $tipo === 'prestador';

$titulo = 'Criar conta — Mãos à Obra';
$descricao = 'Crie sua conta no Mãos à Obra para contratar um profissional ou oferecer seus serviços.';

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>

<main class="cadastro">
    <div class="container">
        <div class="cadastro__wrap">
            <div class="d-flex justify-content-between align-items-center">
                <a href="index.php" class="cadastro__voltar">← Voltar</a>
                <a href="login.php" class="cadastro__voltar">Já tenho conta</a>
            </div>

            <div class="cadastro__card" id="cadastro-card">
                <div class="seletor-tipo" role="group" aria-label="Tipo de conta">
                    <button type="button" class="seletor-tipo__btn <?= $ehPrestador ? '' : 'is-on' ?>" data-tipo="cliente" aria-pressed="<?= $ehPrestador ? 'false' : 'true' ?>">
                        Quero Contratar
                    </button>
                    <button type="button" class="seletor-tipo__btn <?= $ehPrestador ? 'is-on' : '' ?>" data-tipo="prestador" aria-pressed="<?= $ehPrestador ? 'true' : 'false' ?>">
                        Quero Ser um Mãos à Obra
                    </button>
                </div>

                <h1 class="cadastro__titulo" id="titulo-form">
                    <?= $ehPrestador ? 'Cadastre-se e receba novos jobs' : 'Crie sua conta e ache um profissional' ?>
                </h1>
                <p class="cadastro__sub" id="sub-form">
                    <?= $ehPrestador ? 'Mostre seu trabalho para quem está perto de você.' : 'Leva menos de 2 minutos.' ?>
                </p>

                <ol class="passos" id="passos" aria-label="Etapas do cadastro"></ol>

                <div class="alert alert-danger d-none" role="alert" id="form-alerta"></div>

                <form id="form-cadastro" novalidate autocomplete="on" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                    <input type="hidden" name="tipo" id="tipo" value="<?= $tipo ?>">

                    <!-- ========== 1. Seus dados ========== -->
                    <section class="passo" data-passo="dados" aria-labelledby="h-dados">
                        <h2 class="passo__titulo" id="h-dados">Seus dados</h2>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="nome" class="form-label">Nome completo</label>
                                <input type="text" class="form-control" id="nome" name="nome" autocomplete="name" required minlength="3" maxlength="120" data-msg="Digite seu nome completo.">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-7">
                                <label for="email" class="form-label">E-mail</label>
                                <input type="email" class="form-control" id="email" name="email" autocomplete="email" required maxlength="160" data-msg="Digite um e-mail válido.">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-5">
                                <label for="telefone" class="form-label">Celular (WhatsApp)</label>
                                <input type="tel" class="form-control tnum" id="telefone" name="telefone" autocomplete="tel-national" inputmode="numeric" placeholder="(11) 91234-5678" required data-msg="Digite um celular com DDD, por exemplo (11) 91234-5678.">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-12 campo-prestador <?= $ehPrestador ? '' : 'd-none' ?>">
                                <label for="categoria_id" class="form-label">Qual é o seu ofício?</label>
                                <select class="form-select" id="categoria_id" name="categoria_id" <?= $ehPrestador ? 'required' : 'disabled' ?> data-msg="Escolha o seu ofício.">
                                    <option value="">Carregando…</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label for="senha" class="form-label">Senha</label>
                                <input type="password" class="form-control" id="senha" name="senha" autocomplete="new-password" required maxlength="72" aria-describedby="senha-regras" data-msg="Digite uma senha.">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label for="senha_confirmacao" class="form-label">Repita a senha</label>
                                <input type="password" class="form-control" id="senha_confirmacao" name="senha_confirmacao" autocomplete="new-password" required maxlength="72" data-msg="Repita a senha.">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-12">
                                <ul class="senha-regras" id="senha-regras" aria-label="Requisitos da senha">
                                    <li data-req="len">8 caracteres ou mais</li>
                                    <li data-req="upper">1 letra maiúscula</li>
                                    <li data-req="lower">1 letra minúscula</li>
                                    <li data-req="special">1 caractere especial (! @ # $ % …)</li>
                                </ul>
                            </div>
                        </div>

                        <div class="passo__acoes">
                            <button type="button" class="btn btn-primary btn-lg w-100" data-acao="proximo">Continuar</button>
                        </div>
                    </section>

                    <!-- ========== 2. Documentação (só prestador) ========== -->
                    <section class="passo d-none" data-passo="documento" aria-labelledby="h-documento">
                        <h2 class="passo__titulo" id="h-documento">Sua documentação</h2>
                        <p class="passo__sub">Quem contrata quer saber com quem está falando. Envie um documento seu para a gente.</p>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="documento" class="form-label">Documento pessoal (PDF)</label>
                                <input type="file" class="form-control" id="documento" name="documento" accept="application/pdf,.pdf" <?= $ehPrestador ? 'required' : 'disabled' ?> data-msg="Envie o documento em PDF.">
                                <div class="form-text">RG ou CNH (frente e verso no mesmo arquivo). Só PDF, até 5 MB.</div>
                                <div class="invalid-feedback"></div>
                                <div class="arquivo-info d-none" id="arquivo-info" role="status"></div>
                            </div>

                            <div class="col-12">
                                <p class="aviso-seguro">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    Seu documento fica guardado em área privada e não aparece no seu perfil.
                                </p>
                            </div>
                        </div>

                        <div class="passo__acoes passo__acoes--duas">
                            <button type="button" class="btn btn-outline-primary btn-lg" data-acao="voltar">Voltar</button>
                            <button type="button" class="btn btn-primary btn-lg" data-acao="proximo">Continuar</button>
                        </div>
                    </section>

                    <!-- ========== 3. Localização ========== -->
                    <section class="passo d-none" data-passo="localizacao" aria-labelledby="h-localizacao">
                        <h2 class="passo__titulo" id="h-localizacao">Sua localização</h2>
                        <p class="passo__sub" id="sub-localizacao"></p>

                        <?php require __DIR__ . '/partials/campos-endereco.php'; ?>

                        <div class="passo__acoes passo__acoes--duas">
                            <button type="button" class="btn btn-outline-primary btn-lg" data-acao="voltar">Voltar</button>
                            <button type="submit" class="btn btn-primary btn-lg" id="btn-enviar">
                                <span class="btn-enviar__texto">Criar conta</span>
                                <span class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
                            </button>
                        </div>
                    </section>
                </form>

                <div class="cadastro__sucesso d-none" id="cadastro-sucesso" tabindex="-1">
                    <div class="cadastro__check" aria-hidden="true">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    </div>
                    <h2 class="cadastro__titulo" id="sucesso-msg"></h2>
                    <p class="cadastro__sub mb-0">Levando você para a Home…</p>
                    <a href="home.php" id="sucesso-link" class="btn btn-primary btn-lg mt-3">Ir para a Home agora</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="assets/js/comum.js"></script>
<script src="assets/js/cadastro.js"></script>
</body>
</html>
