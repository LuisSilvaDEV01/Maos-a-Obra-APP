$(function () {
    'use strict';

    var $form = $('#form-cadastro');
    var $alerta = $('#form-alerta');
    var $botaoEnviar = $('#btn-enviar');
    var $tipo = $('#tipo');
    var $categoria = $('#categoria_id');
    var $documento = $('#documento');
    var $campoPrestador = $('.campo-prestador');

    var TAM_MAX = 5 * 1024 * 1024; // 5 MB

    var mostrarErro = MO.mostrarErro;
    var limparErro = MO.limparErro;
    var celularValido = MO.celularValido;

    var ROTULOS = { dados: 'Dados', documento: 'Documento', localizacao: 'Localização' };

    var TEXTOS = {
        cliente: {
            titulo: 'Crie sua conta e ache um profissional',
            sub: 'Leva menos de 2 minutos.',
            localizacao: 'Usamos para mostrar profissionais perto de você.'
        },
        prestador: {
            titulo: 'Cadastre-se e receba novos jobs',
            sub: 'Mostre seu trabalho para quem está perto de você.',
            localizacao: 'Usamos para mostrar você a clientes da sua região.'
        }
    };

    var passos = [];
    var atual = 0;

    /* ======================================================================
       Etapas (cliente: dados → localização | prestador: dados → documento → localização)
       ====================================================================== */

    function desenharPassos() {
        var html = $.map(passos, function (nome, i) {
            var classe = i < atual ? 'is-done' : (i === atual ? 'is-on' : '');
            var marca = i < atual ? '✓' : (i + 1);
            return '<li class="' + classe + '"' + (i === atual ? ' aria-current="step"' : '') + '>' +
                '<span class="passos__num">' + marca + '</span>' +
                '<span class="passos__nome">' + ROTULOS[nome] + '</span></li>';
        }).join('');
        $('#passos').html(html);
    }

    function irPara(indice, semFoco) {
        atual = indice;
        $('.passo').addClass('d-none');
        var $secao = $('.passo[data-passo="' + passos[atual] + '"]').removeClass('d-none');
        $('.seletor-tipo').toggleClass('d-none', atual > 0);
        desenharPassos();

        if (!semFoco) {
            var reduzir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            document.getElementById('cadastro-card').scrollIntoView({ behavior: reduzir ? 'auto' : 'smooth', block: 'start' });
            $secao.find('.form-control, .form-select').not(':disabled').first().trigger('focus');
        }
    }

    function definirTipo(tipo) {
        var ehPrestador = tipo === 'prestador';

        $tipo.val(tipo);
        $('.seletor-tipo__btn').each(function () {
            var ativo = $(this).data('tipo') === tipo;
            $(this).toggleClass('is-on', ativo).attr('aria-pressed', ativo);
        });

        $('#titulo-form').text(TEXTOS[tipo].titulo);
        $('#sub-form').text(TEXTOS[tipo].sub);
        $('#sub-localizacao').text(TEXTOS[tipo].localizacao);

        // Campos exclusivos do prestador
        $campoPrestador.toggleClass('d-none', !ehPrestador);
        $categoria.prop('disabled', !ehPrestador).prop('required', ehPrestador);
        $documento.prop('disabled', !ehPrestador).prop('required', ehPrestador);
        if (!ehPrestador) {
            limparErro($categoria);
            limparErro($documento);
            $documento.val('');
            $('#arquivo-info').addClass('d-none');
        }

        passos = ehPrestador ? ['dados', 'documento', 'localizacao'] : ['dados', 'localizacao'];
        irPara(0, true);
        history.replaceState(null, '', '?tipo=' + tipo);
    }

    $('.seletor-tipo__btn').on('click', function () {
        definirTipo($(this).data('tipo'));
    });

    $form.on('click', '[data-acao="proximo"]', function () {
        var invalido = validarPasso(passos[atual]);
        if (invalido) { invalido.focus(); return; }
        irPara(atual + 1);
    });

    $form.on('click', '[data-acao="voltar"]', function () {
        irPara(atual - 1);
    });

    /* ======================================================================
       Erros por campo
       ====================================================================== */

    function mostrarAlerta(mensagem) {
        MO.alerta($alerta, mensagem);
    }

    $form.on('input change', '.form-control, .form-select', function () {
        if (this.id === 'documento') { return; } // tratado em seu próprio evento
        limparErro($(this));
        if (this.id === 'senha') { limparErro($('#senha_confirmacao')); }
    });

    /* ======================================================================
       Regras de validação (espelham as do servidor; o servidor decide de verdade)
       ====================================================================== */

    function regrasSenha(v) {
        return {
            len: v.length >= 8,
            upper: /\p{Lu}/u.test(v),
            lower: /\p{Ll}/u.test(v),
            special: /[^\p{L}\p{N}\s]/u.test(v)
        };
    }

    function senhaForte(v) {
        var r = regrasSenha(v);
        return r.len && r.upper && r.lower && r.special;
    }

    function erroArquivo(arquivo) {
        if (!arquivo) { return 'Envie o documento em PDF.'; }
        if (!/\.pdf$/i.test(arquivo.name) || (arquivo.type && arquivo.type !== 'application/pdf')) {
            return 'Só aceitamos arquivo PDF.';
        }
        if (arquivo.size === 0) { return 'O arquivo está vazio.'; }
        if (arquivo.size > TAM_MAX) { return 'O arquivo passa de 5 MB.'; }
        return null;
    }

    function tamanhoLegivel(bytes) {
        if (bytes < 1048576) { return Math.max(1, Math.round(bytes / 1024)) + ' KB'; }
        return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
    }

    /** Devolve a mensagem de erro do campo, ou null se estiver ok. */
    function erroDoCampo(el) {
        var v = el.value;
        var padrao = $(el).data('msg') || 'Confira este campo.';

        if (el.id === 'documento') { return erroArquivo(el.files[0]); }

        if ($.trim(v) === '') { return el.required ? padrao : null; }

        switch (el.id) {
            case 'nome':
                return $.trim(v).length >= 3 ? null : padrao;
            case 'email':
                return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test($.trim(v)) ? null : padrao;
            case 'telefone':
                return celularValido(v) ? null : padrao;
            case 'senha':
                return senhaForte(v) ? null : 'A senha precisa cumprir todos os requisitos abaixo.';
            case 'senha_confirmacao':
                return v === $('#senha').val() ? null : 'As senhas não são iguais.';
            default:
                return MO.erroEndereco(el);
        }
    }

    /** Valida os campos de uma etapa. Devolve o primeiro campo inválido (ou null). */
    function validarPasso(nome) {
        var primeiro = null;

        $('.passo[data-passo="' + nome + '"]').find('.form-control, .form-select').not(':disabled').each(function () {
            var erro = erroDoCampo(this);
            if (erro) {
                mostrarErro($(this), erro);
                primeiro = primeiro || this;
            }
        });

        return primeiro;
    }

    /* ======================================================================
       Senha: lista de requisitos ao vivo
       ====================================================================== */

    $('#senha').on('input', function () {
        var r = regrasSenha(this.value);
        $('#senha-regras li').each(function () {
            $(this).toggleClass('ok', !!r[$(this).data('req')]);
        });
    });

    /* ======================================================================
       Celular, CEP e documento
       ====================================================================== */

    $('#telefone').on('input', function () { this.value = MO.mascaraCelular(this.value); });

    $documento.on('change', function () {
        var arquivo = this.files[0];
        var $info = $('#arquivo-info');

        if (!arquivo) {
            $info.addClass('d-none');
            limparErro($documento);
            return;
        }

        var erro = erroArquivo(arquivo);
        if (erro) {
            mostrarErro($documento, erro);
            $info.addClass('d-none');
        } else {
            limparErro($documento);
            $info.text('✓ ' + arquivo.name + ' · ' + tamanhoLegivel(arquivo.size)).removeClass('d-none');
        }
    });

    /* ======================================================================
       Categorias (AJAX + JSON)
       ====================================================================== */

    function carregarCategorias() {
        $.getJSON('api/categorias.php')
            .done(function (resp) {
                $categoria.empty().append($('<option>', { value: '', text: 'Escolha seu ofício' }));
                $.each(resp.categorias, function (_, c) {
                    $categoria.append($('<option>', { value: c.id, text: c.nome }));
                });
            })
            .fail(function () {
                $categoria.empty().append($('<option>', { value: '', text: 'Não deu para carregar os ofícios' }));
            });
    }

    MO.iniciarEndereco('');

    /* ======================================================================
       Envio (AJAX + JSON, multipart por causa do PDF)
       ====================================================================== */

    function carregandoEnvio(sim) {
        $botaoEnviar.prop('disabled', sim).find('.spinner-border').toggleClass('d-none', !sim);
        $botaoEnviar.find('.btn-enviar__texto').text(sim ? 'Conferindo seus dados…' : 'Criar conta');
    }

    $form.on('submit', function (ev) {
        ev.preventDefault();

        // Enter nas etapas do meio = "Continuar"
        if (atual < passos.length - 1) {
            $form.find('.passo:not(.d-none) [data-acao="proximo"]').trigger('click');
            return;
        }

        $alerta.addClass('d-none');

        for (var i = 0; i < passos.length; i++) {
            var invalido = validarPasso(passos[i]);
            if (invalido) {
                if (i !== atual) { irPara(i, true); }
                invalido.focus();
                return;
            }
        }

        carregandoEnvio(true);

        $.ajax({
            url: 'api/cadastro.php',
            method: 'POST',
            data: new FormData($form[0]),
            processData: false,
            contentType: false,
            dataType: 'json'
        })
            .done(function (resp) {
                $form.addClass('d-none');
                $('.seletor-tipo, #titulo-form, #sub-form, #passos').addClass('d-none');
                $('#sucesso-msg').text(resp.mensagem);
                $('#cadastro-sucesso').removeClass('d-none').trigger('focus');

                // Já está logado: leva para a Home.
                var destino = resp.redirect || 'home.php';
                $('#sucesso-link').attr('href', destino);
                setTimeout(function () { window.location.href = destino; }, 1800);
            })
            .fail(function (xhr) {
                var resp = xhr.responseJSON || {};
                var gerais = [];
                var primeiro = null;
                var primeiroIndice = passos.length;

                $.each(resp.erros || {}, function (campo, mensagem) {
                    var $campo = $form.find('[name="' + campo + '"]').not('[type="hidden"]');
                    if (!$campo.length) { gerais.push(mensagem); return; }

                    mostrarErro($campo, mensagem);
                    var indice = $.inArray($campo.closest('.passo').data('passo'), passos);
                    if (indice !== -1 && indice < primeiroIndice) {
                        primeiroIndice = indice;
                        primeiro = $campo;
                    }
                });

                if (primeiro) {
                    irPara(primeiroIndice, true);
                    primeiro.trigger('focus');
                }

                mostrarAlerta(gerais.length ? gerais.join(' ') : (resp.mensagem || 'Não deu para enviar agora. Confira sua internet e tente de novo.'));
            })
            .always(function () {
                carregandoEnvio(false);
            });
    });

    /* ======================================================================
       Início
       ====================================================================== */

    definirTipo($tipo.val());
    carregarCategorias();
});
