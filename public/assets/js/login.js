$(function () {
    'use strict';

    var $form = $('#form-login');
    var $alerta = $('#form-alerta');
    var $botao = $('#btn-entrar');

    $form.on('input', '.form-control', function () { MO.limparErro($(this)); });

    $form.on('submit', function (ev) {
        ev.preventDefault();
        $alerta.addClass('d-none');

        var invalido = null;
        $form.find('.form-control').each(function () {
            if ($.trim(this.value) === '') {
                MO.mostrarErro($(this), $(this).data('msg'));
                invalido = invalido || this;
            }
        });
        if (invalido) { invalido.focus(); return; }

        $botao.prop('disabled', true).find('.spinner-border').removeClass('d-none');

        $.ajax({ url: 'api/login.php', method: 'POST', data: $form.serialize(), dataType: 'json' })
            .done(function (resp) {
                window.location.href = resp.redirect || 'home.php';
            })
            .fail(function (xhr) {
                var resp = xhr.responseJSON || {};
                MO.alerta($alerta, resp.mensagem || 'Não deu para entrar agora. Confira sua internet e tente de novo.');
                $botao.prop('disabled', false).find('.spinner-border').addClass('d-none');
            });
    });
});
