<?php
/**
 * Home — versão PRESTADOR (esboço).
 *
 * @var array       $usuario
 * @var string      $papel
 * @var array       $mapa
 * @var array       $recentes
 * @var int         $totalServicos
 * @var int         $totalCartoes
 * @var string|null $statusDocumento pendente | aprovado | rejeitado | null
 */
use App\Core\Texto;

$titulo = 'Meu painel — Mãos à Obra';
$descricao = 'Veja quem está perto de você e acompanhe seus serviços.';
$primeiroNome = explode(' ', trim($usuario['nome']))[0];
$categorias = []; // o prestador não filtra por ofício

$tituloLista = 'Clientes perto de você';
$vazioLista = 'Ninguém nesse raio por enquanto. Aumente a distância.';

$DOC = [
    'pendente'  => ['em-analise', 'Documento em análise', 'Recebemos seu PDF. Avisamos quando for conferido.'],
    'aprovado'  => ['ok', 'Documento aprovado', 'Seu perfil mostra o selo de confiança.'],
    'rejeitado' => ['erro', 'Documento recusado', 'Envie outro documento para aparecer para os clientes.'],
];
$doc = $DOC[$statusDocumento ?? ''] ?? ['erro', 'Sem documento', 'Envie um documento para ganhar a confiança dos clientes.'];

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/nav-app.php';
?>

<main class="app">
    <div class="container">
        <header class="app-saudacao">
            <h1 class="app-saudacao__titulo">Fala, <?= htmlspecialchars($primeiroNome) ?>. Bora pegar serviço?</h1>
            <p class="app-saudacao__sub">
                Você aparece como <strong><?= htmlspecialchars($usuario['categoria'] ?? 'prestador') ?></strong>
                em <?= htmlspecialchars($usuario['cidade'] ?? 'sua região') ?>.
            </p>
        </header>

        <section class="app-secao app-secao--topo" aria-labelledby="h-situacao">
            <h2 class="app-secao__titulo visually-hidden" id="h-situacao">Situação do seu perfil</h2>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="situacao situacao--<?= $doc[0] ?>">
                        <strong><?= $doc[1] ?></strong>
                        <span><?= $doc[2] ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="situacao situacao--info">
                        <strong>Novos pedidos</strong>
                        <span>Em breve os pedidos de clientes chegam aqui.</span>
                    </div>
                </div>
            </div>
        </section>

        <?php require __DIR__ . '/../partials/home-mapa.php'; ?>

        <section class="app-secao" aria-labelledby="h-atalhos">
            <h2 class="app-secao__titulo" id="h-atalhos">Sua conta</h2>

            <div class="row g-3">
                <div class="col-md-4">
                    <a class="atalho" href="historico.php">
                        <span class="atalho__titulo">Serviços prestados</span>
                        <span class="atalho__valor tnum"><?= $totalServicos ?></span>
                        <span class="atalho__texto"><?= $totalServicos === 1 ? 'serviço no histórico' : 'serviços no histórico' ?></span>
                    </a>
                </div>
                <div class="col-md-4">
                    <a class="atalho" href="pagamentos.php">
                        <span class="atalho__titulo">Cartões</span>
                        <span class="atalho__valor tnum"><?= $totalCartoes ?></span>
                        <span class="atalho__texto"><?= $totalCartoes === 1 ? 'cartão salvo' : 'cartões salvos' ?></span>
                    </a>
                </div>
                <div class="col-md-4">
                    <a class="atalho" href="perfil.php">
                        <span class="atalho__titulo">Meu perfil</span>
                        <span class="atalho__valor atalho__valor--texto"><?= htmlspecialchars(Texto::nomePublico($usuario['nome'])) ?></span>
                        <span class="atalho__texto">Ofício, sobre mim e endereço</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="app-secao" aria-labelledby="h-recentes">
            <div class="d-flex align-items-baseline justify-content-between">
                <h2 class="app-secao__titulo" id="h-recentes">Últimos serviços</h2>
                <?php if ($recentes): ?><a href="historico.php" class="app-link">Ver todos</a><?php endif; ?>
            </div>

            <?php
            $servicos = $recentes;
            $rotuloOutro = 'Cliente';
            $vazioTitulo = 'Você ainda não prestou nenhum serviço.';
            $vazioTexto = 'Quando um cliente contratar você, o serviço aparece aqui.';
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
