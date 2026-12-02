/* Home: mapa (Google Maps JavaScript API) + lista de proximidade (AJAX + JSON). */
$(function () {
    'use strict';

    var $secao = $('#app-mapa');
    var PAPEL = $secao.data('papel');
    var CHAVE = String($secao.data('chave') || '');
    var MAP_ID = String($secao.data('mapId') || 'DEMO_MAP_ID');

    // Cor dos pins: contratante procura prestadores (azul da marca); prestador procura clientes (laranja).
    var COR_ALVO = PAPEL === 'cliente' ? '#1D6FD8' : '#EA580C';
    var COR_EU = '#0F172A';

    var $lista = $('#proximos');
    var $vazio = $('#proximos-vazio');
    var $resumo = $('#proximos-resumo');

    var mapa = null;         // google.maps.Map
    var libMarker = null;    // google.maps.marker
    var circulo = null;
    var marcadorEu = null;
    var marcadores = {};     // id -> AdvancedMarkerElement
    var janela = null;       // InfoWindow
    var ultimaResposta = null;

    /* ======================================================================
       Aviso quando o mapa não pode aparecer (sem chave ou chave recusada)
       ====================================================================== */

    function avisoMapa(titulo, texto) {
        $('#mapa').addClass('d-none');
        $('#mapa-aviso-titulo').text(titulo);
        $('#mapa-aviso-texto').text(texto);
        $('#mapa-aviso').removeClass('d-none');
    }

    // O Google chama essa função quando a chave é recusada (restrição, billing, API desativada…).
    window.gm_authFailure = function () {
        avisoMapa('O Google recusou a chave do mapa',
            'Confira a chave, se a Maps JavaScript API está ativada e se o endereço do site está liberado. A lista ao lado continua funcionando.');
    };

    /* ======================================================================
       Proximidade (AJAX + JSON)
       ====================================================================== */

    function buscar() {
        var params = { raio: $('#filtro-raio').val() };
        var cat = $('#filtro-categoria').val();
        if (cat) { params.categoria = cat; }

        $resumo.text('Buscando…');

        $.getJSON('api/proximos.php', params)
            .done(function (resp) {
                ultimaResposta = resp;
                desenharLista(resp);
                desenharMapa(resp);
            })
            .fail(function (xhr) {
                if (xhr.status === 401) { window.location.href = 'login.php'; return; }
                $lista.empty();
                $vazio.addClass('d-none');
                $resumo.text((xhr.responseJSON || {}).mensagem || 'Não deu para buscar agora. Tente de novo.');
            });
    }

    function km(n) { return String(n).replace('.', ',') + ' km'; }

    function desenharLista(resp) {
        var itens = resp.itens;
        $lista.empty();
        $vazio.toggleClass('d-none', itens.length > 0);

        var singular = PAPEL === 'cliente' ? 'profissional' : 'cliente';
        var plural = PAPEL === 'cliente' ? 'profissionais' : 'clientes';
        $resumo.text(itens.length === 0
            ? 'Nenhum ' + singular + ' em ' + resp.raio + ' km'
            : itens.length + ' ' + (itens.length === 1 ? singular : plural) + ' em até ' + resp.raio + ' km');

        $.each(itens, function (_, it) {
            var $li = $('<li>');
            var $b = $('<button type="button" class="proximo">').attr('data-id', it.id);

            var $topo = $('<span class="proximo__topo">');
            $topo.append($('<strong class="proximo__nome">').text(it.nome));
            $topo.append($('<span class="proximo__dist tnum">').text(km(it.distancia)));
            $b.append($topo);

            var sub = PAPEL === 'cliente' ? it.categoria : 'Contratante';
            $b.append($('<span class="proximo__sub">').text(sub + ' · ' + it.bairro));
            if (it.sobre) { $b.append($('<span class="proximo__sobre">').text(it.sobre)); }

            $li.append($b);
            $lista.append($li);
        });
    }

    $lista.on('click', '.proximo', function () {
        var id = $(this).data('id');
        $('.proximo').removeClass('is-on');
        $(this).addClass('is-on');
        focarPin(id);
    });

    /* ======================================================================
       Mapa (Google Maps)
       ====================================================================== */

    function pin(cor) {
        var el = new libMarker.PinElement({ background: cor, borderColor: '#FFFFFF', glyphColor: '#FFFFFF' });
        return el.element;
    }

    function desenharMapa(resp) {
        if (!mapa || !resp.centro || resp.centro.lat === null) { return; }

        var centro = { lat: resp.centro.lat, lng: resp.centro.lng };

        // Limpa o que estava no mapa
        $.each(marcadores, function (_, m) { m.map = null; });
        marcadores = {};
        if (circulo) { circulo.setMap(null); }
        if (janela) { janela.close(); }

        // Raio da busca
        circulo = new google.maps.Circle({
            map: mapa, center: centro, radius: resp.raio * 1000,
            strokeColor: COR_ALVO, strokeOpacity: .5, strokeWeight: 1,
            fillColor: COR_ALVO, fillOpacity: .06, clickable: false
        });

        // Você
        if (marcadorEu) { marcadorEu.map = null; }
        marcadorEu = new libMarker.AdvancedMarkerElement({
            map: mapa, position: centro, title: 'Você', content: pin(COR_EU), zIndex: 1000
        });

        // Os outros (posição já aproximada pelo servidor)
        $.each(resp.itens, function (_, it) {
            var m = new libMarker.AdvancedMarkerElement({
                map: mapa, position: { lat: it.lat, lng: it.lng }, title: it.nome, content: pin(COR_ALVO)
            });
            m.addListener('click', function () {
                focarPin(it.id);
                $('.proximo').removeClass('is-on').filter('[data-id="' + it.id + '"]').addClass('is-on')[0]
                    .scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });
            marcadores[it.id] = m;
        });

        mapa.fitBounds(circulo.getBounds(), 24);
    }

    function focarPin(id) {
        var m = marcadores[id];
        if (!m || !ultimaResposta) { return; }

        var it = $.grep(ultimaResposta.itens, function (x) { return x.id === id; })[0];

        var $c = $('<div class="mapa-info">');
        $c.append($('<strong>').text(it.nome));
        $c.append($('<div>').text((PAPEL === 'cliente' ? it.categoria : 'Contratante') + ' · ' + it.bairro));
        $c.append($('<div class="tnum">').text('a ' + km(it.distancia)));

        janela = janela || new google.maps.InfoWindow();
        janela.setContent($c[0]);
        janela.open({ map: mapa, anchor: m });
        mapa.panTo(m.position);
    }

    // Chamado pelo script do Google quando termina de carregar.
    window.iniciarMapaMO = async function () {
        try {
            var libMapas = await google.maps.importLibrary('maps');
            libMarker = await google.maps.importLibrary('marker');

            mapa = new libMapas.Map(document.getElementById('mapa'), {
                center: { lat: -14.235, lng: -51.925 }, zoom: 4, mapId: MAP_ID,
                mapTypeControl: false, streetViewControl: false, fullscreenControl: true
            });

            if (ultimaResposta) { desenharMapa(ultimaResposta); }
        } catch (e) {
            avisoMapa('Não deu para abrir o mapa', 'A lista ao lado continua funcionando.');
        }
    };

    function carregarGoogle() {
        if (!CHAVE) {
            avisoMapa('Falta a chave do Google Maps',
                'Coloque a chave em config/config.local.php para o mapa aparecer. A lista de pessoas perto de você já funciona.');
            return;
        }

        var s = document.createElement('script');
        s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(CHAVE) +
            '&loading=async&v=weekly&language=pt-BR&region=BR&callback=iniciarMapaMO';
        s.async = true;
        s.onerror = function () {
            avisoMapa('Não deu para carregar o Google Maps', 'Confira sua internet. A lista ao lado continua funcionando.');
        };
        document.head.appendChild(s);
    }

    /* ======================================================================
       Início
       ====================================================================== */

    $('#filtros-mapa').on('submit', function (ev) { ev.preventDefault(); });
    $('#filtro-raio, #filtro-categoria').on('change', buscar);

    buscar();
    carregarGoogle();
});
