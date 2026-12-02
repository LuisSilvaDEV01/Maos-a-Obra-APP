$(function () {
    'use strict';

    var $form = $('#form-perfil');
    var $alerta = $('#form-alerta');
    var $sucesso = $('#form-sucesso');
    var $botao = $('#btn-salvar');

    MO.iniciarEndereco($('#cep').val().replace(/\D/g, ''));

    $('#telefone').on('input', function () { this.value = MO.mascaraCelular(this.value); });

    // Contador do "sobre mim" (só existe na versão do prestador)
    var $sobre = $('#sobre');
    if ($sobre.length) {
        var contar = function () { $('#sobre-contador').text($sobre.val().length + '/300'); };
        $sobre.on('input', contar);
        contar();
    }

    $form.on('input change', '.form-control, .form-select', function () { MO.limparErro($(this)); });

    function erroDoCampo(el) {
        var v = el.value;
        var padrao = $(el).data('msg') || 'Confira este campo.';

        if ($.trim(v) === '') { return el.required ? padrao : null; }

        switch (el.id) {
            case 'nome': return $.trim(v).length >= 3 ? null : padrao;
            case 'telefone': return MO.celularValido(v) ? null : padrao;
            default: return MO.erroEndereco(el);
        }
    }

    function carregando(sim) {
        $botao.prop('disabled', sim).find('.spinner-border').toggleClass('d-none', !sim);
        $botao.find('.btn-salvar__texto').text(sim ? 'Conferindo seus dados…' : 'Salvar alterações');
    }

    $form.on('submit', function (ev) {
        ev.preventDefault();
        $alerta.addClass('d-none');
        $sucesso.addClass('d-none');

        var primeiro = null;
        $form.find('.form-control, .form-select').not(':disabled, [readonly]').each(function () {
            var erro = erroDoCampo(this);
            if (erro) {
                MO.mostrarErro($(this), erro);
                primeiro = primeiro || this;
            }
        });
        if (primeiro) { primeiro.focus(); return; }

        carregando(true);

        $.ajax({ url: 'api/perfil.php', method: 'POST', data: $form.serialize(), dataType: 'json' })
            .done(function (resp) {
                $sucesso.text(resp.mensagem).removeClass('d-none');
                $sucesso[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
                $('.app-nav__nome').text(resp.nome);
                // O endereço já foi gravado: o que está na tela passa a valer como "digitado".
                $('#origem_localizacao').val('digitado');
                $('#latitude, #longitude').val('');
            })
            .fail(function (xhr) {
                var resp = xhr.responseJSON || {};
                var gerais = [];
                var primeiro = null;

                $.each(resp.erros || {}, function (campo, mensagem) {
                    var $campo = $form.find('[name="' + campo + '"]').not('[type="hidden"]');
                    if (!$campo.length) { gerais.push(mensagem); return; }
                    MO.mostrarErro($campo, mensagem);
                    primeiro = primeiro || $campo;
                });

                if (primeiro) { primeiro.trigger('focus'); }
                MO.alerta($alerta, gerais.length ? gerais.join(' ') : (resp.mensagem || 'Não deu para salvar agora. Confira sua internet e tente de novo.'));
            })
            .always(function () { carregando(false); });
    });
});
