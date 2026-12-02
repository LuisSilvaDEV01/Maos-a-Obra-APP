/* Funções compartilhadas entre cadastro, perfil e pagamentos. Exposto em window.MO. */
(function (window, $) {
    'use strict';

    var DDDS = [11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 24, 27, 28, 31, 32, 33, 34, 35, 37, 38,
        41, 42, 43, 44, 45, 46, 47, 48, 49, 51, 53, 54, 55, 61, 62, 63, 64, 65, 66, 67, 68, 69,
        71, 73, 74, 75, 77, 79, 81, 82, 83, 84, 85, 86, 87, 88, 89, 91, 92, 93, 94, 95, 96, 97, 98, 99];

    var MO = {};

    /* ---------- Erros por campo ---------- */

    MO.mostrarErro = function ($campo, mensagem) {
        $campo.addClass('is-invalid');
        $campo.closest('[class*="col-"]').find('.invalid-feedback').first().text(mensagem);
    };

    MO.limparErro = function ($campo) {
        $campo.removeClass('is-invalid');
    };

    MO.statusCampo = function ($el, texto, tipo) {
        $el.removeClass('is-ok is-erro is-info d-none');
        if (!texto) { $el.addClass('d-none').text(''); return; }
        $el.addClass('is-' + tipo).text(texto);
    };

    MO.alerta = function ($alerta, mensagem) {
        $alerta.text(mensagem).removeClass('d-none');
        $alerta[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
    };

    /* ---------- Máscaras e conferências (o servidor decide de verdade) ---------- */

    MO.celularValido = function (v) {
        var d = v.replace(/\D/g, '');
        return d.length === 11 &&
            DDDS.indexOf(parseInt(d.slice(0, 2), 10)) !== -1 &&
            d.charAt(2) === '9' &&
            !/^(\d)\1+$/.test(d);
    };

    MO.mascaraCelular = function (valor) {
        var d = valor.replace(/\D/g, '').slice(0, 11);
        if (d.length > 10) { return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7); }
        if (d.length > 6) { return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6); }
        if (d.length > 2) { return '(' + d.slice(0, 2) + ') ' + d.slice(2); }
        if (d.length > 0) { return '(' + d; }
        return '';
    };

    MO.mascaraCep = function (valor) {
        var d = valor.replace(/\D/g, '').slice(0, 8);
        return d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
    };

    MO.erroEndereco = function (el) {
        var v = el.value;
        var padrao = $(el).data('msg') || 'Confira este campo.';
        if ($.trim(v) === '') { return el.required ? padrao : null; }

        switch (el.id) {
            case 'cep': return v.replace(/\D/g, '').length === 8 ? null : padrao;
            case 'logradouro': return $.trim(v).length >= 3 ? null : padrao;
            case 'numero': return /^(\d[\dA-Za-z\/\- ]{0,9}|s\/?n)$/i.test($.trim(v)) ? null : padrao;
            default: return null;
        }
    };

    /* ---------- Localização: CEP automático e "usar minha localização" ---------- */

    /**
     * Liga o bloco de endereço (partial campos-endereco.php): máscara + busca de CEP e botão de GPS.
     * @param {string} cepAtual CEP já preenchido (só dígitos), para não consultar de novo à toa
     */
    MO.iniciarEndereco = function (cepAtual) {
        var ultimoCep = cepAtual || '';

        function preencherEndereco(e) {
            $.each({ logradouro: e.logradouro, bairro: e.bairro, cidade: e.cidade, uf: e.uf }, function (id, valor) {
                if (valor) {
                    $('#' + id).val(valor);
                    MO.limparErro($('#' + id));
                }
            });
        }

        function voltarParaDigitado() {
            $('#origem_localizacao').val('digitado');
            $('#latitude, #longitude').val('');
            MO.statusCampo($('#gps-status'), '');
        }

        // Se a pessoa mexer no endereço depois de usar o GPS, vale o que ela digitou.
        $('#cep, #logradouro, #bairro, #cidade, #uf').on('input change', voltarParaDigitado);

        function buscarCep(cep) {
            MO.statusCampo($('#cep-status'), 'Buscando CEP…', 'info');

            $.getJSON('api/cep.php', { cep: cep })
                .done(function (resp) {
                    if (cep !== ultimoCep) { return; }
                    preencherEndereco(resp.endereco);
                    MO.statusCampo($('#cep-status'), '✓ CEP encontrado', 'ok');
                    $('#numero').trigger('focus');
                })
                .fail(function (xhr) {
                    if (cep !== ultimoCep) { return; }
                    var resp = xhr.responseJSON || {};
                    if (xhr.status === 404) {
                        MO.statusCampo($('#cep-status'), '');
                        MO.mostrarErro($('#cep'), resp.mensagem || 'Esse CEP não existe.');
                    } else {
                        MO.statusCampo($('#cep-status'), resp.mensagem || 'Não deu para consultar o CEP. Digite o endereço.', 'erro');
                    }
                });
        }

        $('#cep').on('input', function () {
            this.value = MO.mascaraCep(this.value);
            var cep = this.value.replace(/\D/g, '');

            if (cep.length < 8) {
                ultimoCep = '';
                MO.statusCampo($('#cep-status'), '');
                return;
            }
            if (cep !== ultimoCep) {
                ultimoCep = cep;
                buscarCep(cep);
            }
        });

        function carregandoGps(sim, texto) {
            $('#btn-gps').prop('disabled', sim);
            $('.btn-gps__texto').text(sim ? (texto || 'Buscando…') : 'Usar minha localização');
        }

        $('#btn-gps').on('click', function () {
            var $status = $('#gps-status');

            if (!navigator.geolocation) {
                MO.statusCampo($status, 'Seu navegador não deixa pegar a localização. Digite o endereço abaixo.', 'erro');
                return;
            }

            carregandoGps(true, 'Buscando sua localização…');
            MO.statusCampo($status, '');

            navigator.geolocation.getCurrentPosition(function (pos) {
                var lat = pos.coords.latitude;
                var lng = pos.coords.longitude;
                var precisao = Math.round(pos.coords.accuracy);

                carregandoGps(true, 'Achando seu endereço…');

                $.getJSON('api/reverso.php', { lat: lat, lng: lng })
                    .done(function (resp) {
                        var e = resp.endereco;

                        $('#cep').val(MO.mascaraCep(e.cep || ''));
                        $('#numero').val(e.numero || '');
                        $('#complemento').val('');
                        $.each({ logradouro: e.logradouro, bairro: e.bairro, cidade: e.cidade, uf: e.uf }, function (id, valor) {
                            $('#' + id).val(valor || '');
                        });
                        $('#cep, #logradouro, #numero, #bairro, #cidade, #uf').each(function () { MO.limparErro($(this)); });
                        MO.statusCampo($('#cep-status'), '');
                        ultimoCep = (e.cep || '');

                        $('#origem_localizacao').val('navegador');
                        $('#latitude').val(lat.toFixed(7));
                        $('#longitude').val(lng.toFixed(7));

                        var faltando = !e.cep || !e.numero || !e.logradouro || !e.bairro;
                        MO.statusCampo($status,
                            '✓ Localização do navegador capturada (precisão de cerca de ' + precisao + ' m). ' +
                            (faltando ? 'Preencha o que ficou faltando.' : 'Confira os dados.'),
                            'ok');
                    })
                    .fail(function (xhr) {
                        var resp = xhr.responseJSON || {};
                        MO.statusCampo($status, resp.mensagem || 'Não deu para achar seu endereço. Digite ele abaixo.', 'erro');
                    })
                    .always(function () { carregandoGps(false); });
            }, function (erro) {
                var msgs = {
                    1: 'Você bloqueou a localização no navegador. Libere o acesso ou digite o endereço abaixo.',
                    2: 'Não conseguimos descobrir onde você está. Digite o endereço abaixo.',
                    3: 'Demorou demais para achar sua localização. Tente de novo ou digite o endereço abaixo.'
                };
                MO.statusCampo($status, msgs[erro.code] || msgs[2], 'erro');
                carregandoGps(false);
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
        });
    };

    /** Token CSRF da página (meta tag) em todo POST via jQuery. */
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
        $.ajaxSetup({ headers: { 'X-CSRF-Token': meta.content } });
    }

    window.MO = MO;
})(window, jQuery);
