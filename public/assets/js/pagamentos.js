$(function () {
    'use strict';

    var $form = $('#form-cartao');
    var $lista = $('#cartoes');
    var $vazio = $('#cartoes-vazio');
    var $alerta = $('#cartao-alerta');
    var $sucesso = $('#cartao-sucesso');
    var $botao = $('#btn-cartao');
    var $numero = $('#cartao-numero');
    var $tag = $('#cartao-bandeira');
    var MAXIMO = parseInt($('#secao-novo-cartao').data('maximo'), 10) || 5;

    /* ======================================================================
       Bandeira + Luhn (tudo no navegador: o número completo nunca é enviado)
       ====================================================================== */

    function digitos(v) { return v.replace(/\D/g, ''); }

    function bandeira(num) {
        if (/^3[47]/.test(num)) { return 'American Express'; }
        if (/^(606282|3841)/.test(num)) { return 'Hipercard'; }
        if (/^(4011(78|79)|431274|438935|451416|457393|4576(31|32)|504175|506699|5067|509|627780|636297|636368|65003|65004|65005|65031|65032|65033|65035|65036|65037|65038|65039|65040|65041|65042|65043|65045|65048|65049|6505|6507|6509|6516|6550)/.test(num)) { return 'Elo'; }
        if (/^4/.test(num)) { return 'Visa'; }
        if (/^(5[1-5]|2(2[2-9][1-9]|2[3-9]|[3-6]|7[01]|720))/.test(num)) { return 'Mastercard'; }
        return null;
    }

    function luhn(num) {
        var soma = 0, dobra = false;
        for (var i = num.length - 1; i >= 0; i--) {
            var d = parseInt(num.charAt(i), 10);
            if (dobra) { d *= 2; if (d > 9) { d -= 9; } }
            soma += d;
            dobra = !dobra;
        }
        return soma % 10 === 0;
    }

    function agrupar(num, marca) {
        if (marca === 'American Express') {
            return [num.slice(0, 4), num.slice(4, 10), num.slice(10, 15)].filter(Boolean).join(' ');
        }
        return num.replace(/(.{4})/g, '$1 ').trim();
    }

    $numero.on('input', function () {
        var num = digitos(this.value).slice(0, 19);
        var marca = bandeira(num);
        this.value = agrupar(num, marca);
        $tag.toggleClass('d-none', !marca).text(marca || '');
    });

    $('#cartao-validade').on('input', function () {
        var d = digitos(this.value).slice(0, 4);
        this.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });

    $('.seletor-tipo--cartao').on('change', 'input', function () {
        $('.seletor-tipo--cartao .seletor-tipo__btn').removeClass('is-on');
        $(this).closest('.seletor-tipo__btn').addClass('is-on');
    });

    $form.on('input change', '.form-control', function () { MO.limparErro($(this)); });

    /* ======================================================================
       Validação do formulário
       ====================================================================== */

    function lerValidade() {
        var m = /^(\d{2})\/(\d{2})$/.exec($('#cartao-validade').val());
        if (!m) { return null; }
        var mes = parseInt(m[1], 10);
        var ano = 2000 + parseInt(m[2], 10);
        var hoje = new Date();
        if (mes < 1 || mes > 12) { return null; }
        if (ano < hoje.getFullYear() || (ano === hoje.getFullYear() && mes < hoje.getMonth() + 1)) { return 'vencido'; }
        if (ano > hoje.getFullYear() + 20) { return null; }
        return { mes: mes, ano: ano };
    }

    function validar() {
        var primeiro = null;
        function falha($c, msg) { MO.mostrarErro($c, msg); primeiro = primeiro || $c[0]; }

        var num = digitos($numero.val());
        var marca = bandeira(num);
        if (num.length < 13 || num.length > 19 || !luhn(num)) {
            falha($numero, 'Número de cartão inválido. Confira os dígitos.');
        } else if (!marca) {
            falha($numero, 'Não reconhecemos a bandeira desse cartão.');
        }

        var $titular = $('#cartao-titular');
        var titular = $.trim($titular.val().replace(/\s+/g, ' '));
        if (titular.length < 3 || !/^[\p{L} '.\-]+$/u.test(titular)) {
            falha($titular, $titular.data('msg'));
        }

        var $validade = $('#cartao-validade');
        var validade = lerValidade();
        if (validade === 'vencido') { falha($validade, 'Esse cartão está vencido.'); }
        else if (!validade) { falha($validade, $validade.data('msg')); }

        return primeiro ? null : { num: num, marca: marca, titular: titular, validade: validade };
    }

    /* ======================================================================
       Lista de cartões (AJAX + JSON)
       ====================================================================== */

    function tipoRotulo(t) { return t === 'credito' ? 'Crédito' : 'Débito'; }

    function desenhar(cartoes) {
        $lista.empty();
        $vazio.toggleClass('d-none', cartoes.length > 0);

        $.each(cartoes, function (_, c) {
            var mm = ('0' + c.validade_mes).slice(-2) + '/' + String(c.validade_ano).slice(-2);

            var $li = $('<li class="cartao-item">').toggleClass('is-padrao', c.padrao);
            var $info = $('<div class="cartao-item__info">');
            $info.append($('<strong class="cartao-item__titulo">').text(c.bandeira + ' final ' + c.ultimos4));
            $info.append($('<span class="cartao-item__meta">').text(
                tipoRotulo(c.tipo) + ' · vence ' + mm + ' · ' + c.titular + (c.apelido ? ' · ' + c.apelido : '')
            ));
            $li.append($info);

            var $acoes = $('<div class="cartao-item__acoes">');
            if (c.padrao) {
                $acoes.append($('<span class="status-badge status-badge--concluido">').text('Principal'));
            } else {
                $acoes.append($('<button type="button" class="btn btn-outline-primary btn-sm">').text('Tornar principal')
                    .attr('data-acao', 'padrao').attr('data-id', c.id));
            }
            $acoes.append($('<button type="button" class="btn btn-sm btn-remover">').text('Remover')
                .attr('data-acao', 'remover').attr('data-id', c.id)
                .attr('aria-label', 'Remover cartão ' + c.bandeira + ' final ' + c.ultimos4));
            $li.append($acoes);

            $lista.append($li);
        });

        var cheio = cartoes.length >= MAXIMO;
        $('#cartao-limite').text(cheio
            ? 'Você chegou ao limite de ' + MAXIMO + ' cartões. Remova um para adicionar outro.'
            : 'Pode salvar até ' + MAXIMO + ' cartões.');
        $botao.prop('disabled', cheio);
    }

    function carregar() {
        $.getJSON('api/cartoes.php')
            .done(function (resp) { desenhar(resp.cartoes); })
            .fail(function () {
                $vazio.removeClass('d-none').text('Não deu para carregar seus cartões. Recarregue a página.');
            });
    }

    function acao(dados) {
        return $.ajax({ url: 'api/cartoes.php', method: 'POST', data: dados, dataType: 'json' });
    }

    $lista.on('click', '[data-acao]', function () {
        var $b = $(this);
        var id = $b.data('id');

        if ($b.data('acao') === 'remover' && !window.confirm('Remover esse cartão?')) { return; }

        $b.prop('disabled', true);
        acao({ acao: $b.data('acao'), id: id })
            .done(function (resp) { desenhar(resp.cartoes); })
            .fail(function (xhr) {
                $b.prop('disabled', false);
                MO.alerta($alerta, (xhr.responseJSON || {}).mensagem || 'Não deu para atualizar agora. Tente de novo.');
            });
    });

    /* ======================================================================
       Envio
       ====================================================================== */

    $form.on('submit', function (ev) {
        ev.preventDefault();
        $alerta.addClass('d-none');
        $sucesso.addClass('d-none');

        var dados = validar();
        if (!dados) { $form.find('.is-invalid').first().trigger('focus'); return; }

        $botao.prop('disabled', true).find('.spinner-border').removeClass('d-none');

        // Só o que pode ser guardado: bandeira, 4 últimos dígitos, titular e validade.
        acao({
            acao: 'criar',
            tipo: $form.find('input[name="tipo"]:checked').val(),
            bandeira: dados.marca,
            ultimos4: dados.num.slice(-4),
            titular: dados.titular,
            validade_mes: dados.validade.mes,
            validade_ano: dados.validade.ano,
            apelido: $.trim($('#cartao-apelido').val()),
            padrao: $('#cartao-padrao').is(':checked') ? 1 : ''
        })
            .done(function (resp) {
                desenhar(resp.cartoes);
                $form[0].reset();
                $tag.addClass('d-none').text('');
                $('.seletor-tipo--cartao .seletor-tipo__btn').removeClass('is-on').first().addClass('is-on');
                $sucesso.text(resp.mensagem).removeClass('d-none');
            })
            .fail(function (xhr) {
                var resp = xhr.responseJSON || {};
                var mapa = { numero: $numero, titular: $('#cartao-titular'), validade: $('#cartao-validade'), apelido: $('#cartao-apelido') };
                var gerais = [];

                $.each(resp.erros || {}, function (campo, msg) {
                    if (mapa[campo]) { MO.mostrarErro(mapa[campo], msg); } else { gerais.push(msg); }
                });

                if (!resp.erros || gerais.length || !Object.keys(resp.erros).length) {
                    MO.alerta($alerta, gerais.join(' ') || resp.mensagem || 'Não deu para salvar agora. Tente de novo.');
                }
            })
            .always(function () {
                // Desbloqueia pelo tamanho da lista (se encheu, o desenhar() já travou o botão).
                $botao.find('.spinner-border').addClass('d-none');
                if ($lista.children().length < MAXIMO) { $botao.prop('disabled', false); }
            });
    });

    carregar();
});
