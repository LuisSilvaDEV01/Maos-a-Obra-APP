<?php
/**
 * Mapa (Google Maps) + lista de proximidade. Compartilhado pelas duas Homes; o texto vem de quem inclui.
 *
 * @var string $papel
 * @var array  $mapa          chave, mapId, raio, raioMax
 * @var array  $categorias    só para o contratante (filtro por ofício)
 * @var string $tituloLista   ex.: "Profissionais perto de você"
 * @var string $vazioLista    mensagem quando não há ninguém no raio
 */
$raios = array_values(array_filter([5, 10, 30, 50, 100], static fn (int $r): bool => $r <= $mapa['raioMax']));
?>
<section class="app-mapa" aria-labelledby="h-mapa"
         data-papel="<?= htmlspecialchars($papel) ?>"
         data-chave="<?= htmlspecialchars($mapa['chave']) ?>"
         data-map-id="<?= htmlspecialchars($mapa['mapId']) ?>"
         id="app-mapa">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <h2 class="app-secao__titulo mb-0" id="h-mapa"><?= htmlspecialchars($tituloLista) ?></h2>

        <form class="app-filtros" id="filtros-mapa" novalidate>
            <?php if (!empty($categorias)): ?>
                <div>
                    <label for="filtro-categoria" class="form-label mb-1">Ofício</label>
                    <select class="form-select" id="filtro-categoria">
                        <option value="">Todos</option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div>
                <label for="filtro-raio" class="form-label mb-1">Distância</label>
                <select class="form-select" id="filtro-raio">
                    <?php foreach ($raios as $r): ?>
                        <option value="<?= $r ?>" <?= $r === $mapa['raio'] ? 'selected' : '' ?>>até <?= $r ?> km</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="mapa-box">
                <div id="mapa" class="mapa" role="application" aria-label="Mapa com pessoas perto de você"></div>

                <div class="mapa-aviso d-none" id="mapa-aviso" role="status">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                    <strong id="mapa-aviso-titulo">Mapa indisponível</strong>
                    <span id="mapa-aviso-texto"></span>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="proximos-cabecalho" aria-live="polite">
                <span id="proximos-resumo">Buscando…</span>
            </div>
            <ul class="proximos" id="proximos" aria-label="<?= htmlspecialchars($tituloLista) ?>"></ul>
            <p class="proximos-vazio d-none" id="proximos-vazio"><?= htmlspecialchars($vazioLista) ?></p>
        </div>
    </div>
</section>
