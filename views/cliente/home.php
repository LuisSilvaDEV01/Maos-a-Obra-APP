<?php
/**
 * Home — versão CONTRATANTE (esboço).
 *
 * @var array  $usuario
 * @var string $papel
 * @var array  $mapa
 * @var array  $categorias
 * @var array  $recentes
 * @var int    $totalServicos
 * @var int    $totalCartoes
 */
use App\Core\Texto;

$titulo = 'Home — Mãos à Obra';
$descricao = 'Encontre profissionais perto de você.';
$primeiroNome = explode(' ', trim($usuario['nome']))[0];

$tituloLista = 'Profissionais perto de você';
$vazioLista = 'Ninguém nesse raio por enquanto. Aumente a distância ou troque o ofício.';

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Oi, <?= htmlspecialchars($primeiroNome) ?>. Quem você precisa hoje?</h1>
            <p class="app-saudacao__sub">Veja quem está perto de <?= htmlspecialchars($usuario['bairro'] ?? 'você') ?> e chame na hora.</p>
        </header>

        <?php require __DIR__ . '/../partials/home-mapa.php'; ?>

        <section class="app-secao" aria-labelledby="h-atalhos">
            <h2 class="app-secao__titulo" id="h-atalhos">Sua conta</h2>

            <div class="row g-3">
                <div class="col-md-4">
                    <a class="atalho" href="historico.php">
                        <span class="atalho__titulo">Meus pedidos</span>
                        <span class="atalho__valor tnum"><?= $totalServicos ?></span>
                        <span class="atalho__texto"><?= $totalServicos === 1 ? 'serviço contratado' : 'serviços contratados' ?></span>
                    </a>
                </div>
                <div class="col-md-4">
                    <a class="atalho" href="pagamentos.php">
                        <span class="atalho__titulo">Pagamentos</span>
                        <span class="atalho__valor tnum"><?= $totalCartoes ?></span>
                        <span class="atalho__texto"><?= $totalCartoes === 1 ? 'cartão salvo' : 'cartões salvos' ?></span>
                    </a>
                </div>
                <div class="col-md-4">
                    <a class="atalho" href="perfil.php">
                        <span class="atalho__titulo">Meu perfil</span>
                        <span class="atalho__valor atalho__valor--texto"><?= htmlspecialchars(Texto::nomePublico($usuario['nome'])) ?></span>
                        <span class="atalho__texto">Editar dados e endereço</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="app-secao" aria-labelledby="h-recentes">
            <div class="d-flex align-items-baseline justify-content-between">
                <h2 class="app-secao__titulo" id="h-recentes">Últimos pedidos</h2>
                <?php if ($recentes): ?><a href="historico.php" class="app-link">Ver todos</a><?php endif; ?>
            </div>

            <?php
            $servicos = $recentes;
            $rotuloOutro = 'Profissional';
            $vazioTitulo = 'Você ainda não contratou nenhum serviço.';
            $vazioTexto = 'Escolha um profissional no mapa acima e peça seu primeiro orçamento.';
            $vazioLink = null;
            require __DIR__ . '/../partials/servicos-lista.php';
            ?>
        </section>
    </div>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="assets/js/comum.js"></script>
<script src="assets/js/home.js"></script>
</body>
</html>
