<?php
/**
 * Perfil — versão PRESTADOR: dados, ofício, "sobre mim", documento e endereço.
 *
 * @var array  $usuario
 * @var string $papel
 * @var array  $categorias
 * @var string|null $statusDocumento
 */
use App\Models\Usuario;

$titulo = 'Meu perfil — Mãos à Obra';
$descricao = 'Edite seus dados, seu ofício e como você aparece para os clientes.';

$tel = (string) $usuario['telefone'];
$telefoneMascarado = strlen($tel) === 11 ? sprintf('(%s) %s-%s', substr($tel, 0, 2), substr($tel, 2, 5), substr($tel, 7)) : $tel;
$cep = (string) $usuario['cep'];
$endereco = ['cep' => strlen($cep) === 8 ? substr($cep, 0, 5) . '-' . substr($cep, 5) : $cep] + $usuario;

$statusDocumento = (new Usuario())->statusDocumento($usuario['id']);
$DOC = ['pendente' => 'Em análise', 'aprovado' => 'Aprovado', 'rejeitado' => 'Recusado'];

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container app-estreito">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Meu perfil</h1>
            <p class="app-saudacao__sub">É assim que os clientes conhecem o seu trabalho.</p>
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
                        <div class="form-text">Os clientes veem só o primeiro nome e a inicial do sobrenome.</div>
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

            <section aria-labelledby="h-oficio">
                <h2 class="app-secao__titulo" id="h-oficio">Seu trabalho</h2>

                <div class="row g-3">
                    <div class="col-12">
                        <label for="categoria_id" class="form-label">Seu ofício</label>
                        <select class="form-select" id="categoria_id" name="categoria_id" required data-msg="Escolha o seu ofício.">
                            <option value="">Escolha seu ofício</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) $usuario['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="col-12">
                        <label for="sobre" class="form-label">Sobre mim <span class="text-secondary fw-normal">(opcional)</span></label>
                        <textarea class="form-control" id="sobre" name="sobre" rows="3" maxlength="300" placeholder="Conte há quanto tempo trabalha, o que faz de melhor…"><?= htmlspecialchars((string) ($usuario['sobre'] ?? '')) ?></textarea>
                        <div class="form-text d-flex justify-content-between">
                            <span>Aparece para quem procura profissional.</span>
                            <span class="tnum" id="sobre-contador" aria-live="off">0/300</span>
                        </div>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="col-12">
                        <p class="documento-status">
                            <strong>Documento:</strong>
                            <?= $statusDocumento ? ($DOC[$statusDocumento] ?? htmlspecialchars($statusDocumento)) : 'Não enviado' ?>
                            <span class="text-secondary">· Troca de documento ainda não está disponível.</span>
                        </p>
                    </div>
                </div>
            </section>

            <section aria-labelledby="h-local">
                <h2 class="app-secao__titulo" id="h-local">Onde você atende</h2>
                <p class="app-secao__sub">É a partir do seu endereço que os clientes perto de você encontram você.</p>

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
