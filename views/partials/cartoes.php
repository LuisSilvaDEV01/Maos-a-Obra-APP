<?php
/**
 * Lista de cartões salvos + formulário de novo cartão (crédito ou débito).
 * A lista é desenhada pelo pagamentos.js a partir de api/cartoes.php (JSON).
 *
 * O número completo do cartão fica só neste formulário, na memória do navegador: ele é conferido
 * (bandeira + algoritmo de Luhn) e só os 4 últimos dígitos seguem para o servidor. O CVV nem é pedido.
 *
 * @var int $maximo
 */
$anoAtual = (int) date('Y');
?>
<section aria-labelledby="h-salvos">
    <h2 class="app-secao__titulo" id="h-salvos">Cartões salvos</h2>

    <ul class="cartoes" id="cartoes" aria-live="polite"></ul>
    <p class="vazio vazio--simples d-none" id="cartoes-vazio">Você ainda não salvou nenhum cartão.</p>
</section>

<section aria-labelledby="h-novo" data-maximo="<?= (int) $maximo ?>" id="secao-novo-cartao">
    <h2 class="app-secao__titulo" id="h-novo">Adicionar cartão</h2>
    <p class="app-secao__sub" id="cartao-limite">Pode salvar até <?= (int) $maximo ?> cartões.</p>

    <div class="alert alert-danger d-none" role="alert" id="cartao-alerta"></div>
    <div class="alert alert-success d-none" role="status" id="cartao-sucesso"></div>

    <form id="form-cartao" class="app-form" novalidate autocomplete="off">
        <div class="row g-3">
            <div class="col-12">
                <div class="seletor-tipo seletor-tipo--cartao" role="radiogroup" aria-label="Tipo do cartão">
                    <label class="seletor-tipo__btn is-on" data-tipo="credito">
                        <input type="radio" name="tipo" value="credito" checked class="visually-hidden"> Crédito
                    </label>
                    <label class="seletor-tipo__btn" data-tipo="debito">
                        <input type="radio" name="tipo" value="debito" class="visually-hidden"> Débito
                    </label>
                </div>
            </div>

            <!-- Sem atributo name de propósito: esses campos nunca são enviados ao servidor. -->
            <div class="col-12">
                <label for="cartao-numero" class="form-label">Número do cartão</label>
                <div class="input-bandeira">
                    <input type="text" class="form-control tnum" id="cartao-numero" inputmode="numeric" autocomplete="off" maxlength="23" placeholder="0000 0000 0000 0000" data-msg="Digite o número do cartão.">
                    <span class="input-bandeira__tag d-none" id="cartao-bandeira" aria-live="polite"></span>
                </div>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-12">
                <label for="cartao-titular" class="form-label">Nome no cartão</label>
                <input type="text" class="form-control" id="cartao-titular" autocomplete="off" maxlength="80" data-msg="Digite o nome como está no cartão.">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-6 col-md-4">
                <label for="cartao-validade" class="form-label">Validade</label>
                <input type="text" class="form-control tnum" id="cartao-validade" inputmode="numeric" autocomplete="off" maxlength="5" placeholder="MM/AA" data-msg="Digite a validade (MM/AA).">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-12 col-md-8">
                <label for="cartao-apelido" class="form-label">Apelido <span class="text-secondary fw-normal">(opcional)</span></label>
                <input type="text" class="form-control" id="cartao-apelido" maxlength="40" placeholder="Ex.: Cartão do trabalho">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="cartao-padrao">
                    <label class="form-check-label" for="cartao-padrao">Usar como cartão principal</label>
                </div>
            </div>

            <div class="col-12">
                <p class="aviso-seguro">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    Guardamos só a bandeira, os 4 últimos números, o nome e a validade. O número completo e o código de segurança não ficam salvos.
                </p>
            </div>
        </div>

        <div class="app-form__acoes">
            <button type="submit" class="btn btn-primary btn-lg" id="btn-cartao">
                <span class="btn-cartao__texto">Salvar cartão</span>
                <span class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
            </button>
        </div>
    </form>
</section>
