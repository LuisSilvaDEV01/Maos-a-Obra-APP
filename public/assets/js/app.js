// Alternância de tema claro/escuro (o tema inicial é aplicado no <head>).
(function () {
    var botao = document.getElementById('btn-tema');
    if (!botao) { return; }

    botao.addEventListener('click', function () {
        var raiz = document.documentElement;
        var novo = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        raiz.setAttribute('data-bs-theme', novo);
        localStorage.setItem('mo-tema', novo);
    });
})();
