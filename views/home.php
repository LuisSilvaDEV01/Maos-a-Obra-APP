<?php
$titulo = 'Mãos à Obra — O profissional certo, na hora em que a obra pede';
$descricao = 'Encontre pedreiro, eletricista, encanador e outros profissionais avaliados perto de você — ou ofereça seus serviços e consiga novos jobs todos os dias.';

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>

<!-- Ícone de pin reaproveitado no mockup -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="pin" viewBox="0 0 24 32">
        <path d="M12 0C5.4 0 0 5.2 0 11.7 0 20 12 32 12 32s12-12 12-20.3C24 5.2 18.6 0 12 0z" fill="currentColor"/>
        <circle cx="12" cy="11.5" r="4.5" fill="#fff"/>
    </symbol>
</svg>

<main>
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <p class="hero-badge reveal" style="--d:0ms">
                        <span class="hero-badge__dot" aria-hidden="true"></span>
                        Disponível agora para clientes e profissionais
                    </p>

                    <h1 class="hero-title reveal" style="--d:80ms">
                        Precisou de pedreiro, eletricista ou encanador? Resolva em minutos.
                    </h1>

                    <p class="hero-sub reveal" style="--d:160ms">
                        Conectamos você a profissionais de serviços gerais e construção avaliados perto de você
                        e ajudamos prestadores de serviço a conseguirem novos jobs todos os dias.
                    </p>

                    <div class="hero-ctas reveal" style="--d:240ms">
                        <a href="cadastro.php?tipo=cliente" class="btn btn-primary btn-lg btn-cta">
                            Quero Contratar um Mãos à Obra
                        </a>
                        <a href="cadastro.php?tipo=prestador" class="btn btn-outline-primary btn-lg btn-cta">
                            Quero Ser um Mãos à Obra
                        </a>
                    </div>
                </div>

                <div class="col-lg-5 d-flex justify-content-center reveal" style="--d:320ms">
                    <!-- Mockup do app (ilustração; o mapa real do Google entra nas próximas telas) -->
                    <div class="phone" role="img" aria-label="Prévia do app: mapa com profissionais próximos, filtro por categoria e card com avaliação, distância e estimativa">
                        <div class="phone__screen" aria-hidden="true">
                            <div class="phone__search">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                                Eletricista perto de você
                            </div>

                            <div class="phone__chips">
                                <span class="is-on">Eletricista</span>
                                <span>Pedreiro</span>
                                <span>Encanador</span>
                            </div>

                            <div class="phone__map">
                                <span class="phone__road"></span>
                                <span class="phone__park"></span>

                                <svg class="pin pin--1"><use href="#pin"/></svg>
                                <svg class="pin pin--2"><use href="#pin"/></svg>
                                <svg class="pin pin--3"><use href="#pin"/></svg>
                                <svg class="pin pin--sel"><use href="#pin"/></svg>

                                <div class="phone__card">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="phone__avatar">CB</span>
                                        <div class="lh-sm">
                                            <strong class="d-block">Carlos Batista</strong>
                                            <small class="phone__muted">Eletricista · <span class="phone__online">Disponível</span></small>
                                        </div>
                                    </div>
                                    <div class="phone__stats tnum">
                                        <span>★ 4,9</span>
                                        <span>2,4 km</span>
                                        <span>R$ 120–180</span>
                                    </div>
                                    <span class="phone__call">Chamar agora</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-final">
        <div class="container text-center">
            <h2 class="cta-final__title">O profissional certo, na hora em que a obra pede.</h2>
            <p class="cta-final__sub">Escolha como você quer começar.</p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                <a href="cadastro.php?tipo=cliente" class="btn btn-primary btn-lg btn-cta">Quero Contratar um Mãos à Obra</a>
                <a href="cadastro.php?tipo=prestador" class="btn btn-outline-light btn-lg btn-cta">Quero Ser um Mãos à Obra</a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
