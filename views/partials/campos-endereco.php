<?php
use App\Services\ValidadorEndereco;

/**
 * Bloco de endereço: botão de GPS + campos. Usado no cadastro e no perfil.
 * Espera o jQuery + comum.js na página e chama MO.iniciarEndereco().
 *
 * @var array<string, mixed> $endereco valores iniciais (opcional)
 */
$endereco = $endereco ?? [];
$v = static fn (string $campo): string => htmlspecialchars((string) ($endereco[$campo] ?? ''));
?>
<input type="hidden" name="origem_localizacao" id="origem_localizacao" value="digitado">
<input type="hidden" name="latitude" id="latitude" value="">
<input type="hidden" name="longitude" id="longitude" value="">

<button type="button" class="btn btn-outline-primary btn-lg w-100" id="btn-gps">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
    <span class="btn-gps__texto">Usar minha localização</span>
</button>
<p class="gps-status d-none" id="gps-status" role="status" aria-live="polite"></p>

<div class="divisor"><span>ou digite o endereço</span></div>

<div class="row g-3">
    <div class="col-md-4">
        <label for="cep" class="form-label">CEP</label>
        <input type="text" class="form-control tnum" id="cep" name="cep" autocomplete="postal-code" inputmode="numeric" placeholder="00000-000" maxlength="9" required value="<?= $v('cep') ?>" data-msg="Digite um CEP com 8 números.">
        <div class="invalid-feedback"></div>
        <div class="campo-status d-none" id="cep-status" role="status"></div>
    </div>

    <div class="col-md-8">
        <label for="logradouro" class="form-label">Rua</label>
        <input type="text" class="form-control" id="logradouro" name="logradouro" autocomplete="address-line1" required minlength="3" maxlength="160" value="<?= $v('logradouro') ?>" data-msg="Digite o nome da rua.">
        <div class="invalid-feedback"></div>
    </div>

    <div class="col-5 col-md-3">
        <label for="numero" class="form-label">Número</label>
        <input type="text" class="form-control" id="numero" name="numero" autocomplete="off" required maxlength="10" placeholder="123 ou S/N" value="<?= $v('numero') ?>" data-msg="Digite o número (ou S/N).">
        <div class="invalid-feedback"></div>
    </div>

    <div class="col-7 col-md-9">
        <label for="complemento" class="form-label">Complemento <span class="text-secondary fw-normal">(opcional)</span></label>
        <input type="text" class="form-control" id="complemento" name="complemento" autocomplete="address-line2" maxlength="80" placeholder="Apto, bloco, casa dos fundos…" value="<?= $v('complemento') ?>">
        <div class="invalid-feedback"></div>
    </div>

    <div class="col-md-6">
        <label for="bairro" class="form-label">Bairro</label>
        <input type="text" class="form-control" id="bairro" name="bairro" required maxlength="80" value="<?= $v('bairro') ?>" data-msg="Digite o bairro.">
        <div class="invalid-feedback"></div>
    </div>

    <div class="col-8 col-md-4">
        <label for="cidade" class="form-label">Cidade</label>
        <input type="text" class="form-control" id="cidade" name="cidade" autocomplete="address-level2" required maxlength="80" value="<?= $v('cidade') ?>" data-msg="Digite sua cidade.">
        <div class="invalid-feedback"></div>
    </div>

    <div class="col-4 col-md-2">
        <label for="uf" class="form-label">Estado</label>
        <select class="form-select" id="uf" name="uf" autocomplete="address-level1" required data-msg="Escolha o estado.">
            <option value="">UF</option>
            <?php foreach (ValidadorEndereco::UFS as $uf): ?>
                <option value="<?= $uf ?>" <?= ($endereco['uf'] ?? '') === $uf ? 'selected' : '' ?>><?= $uf ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"></div>
    </div>
</div>
