</main>

<footer class="footer-bar">
    &copy; <?= date('Y') ?> Conectando Solidariedade — Visibilidade, apoio e causas sociais.
</footer>

<script>
(function () {
    var basePath = <?= json_encode($basePath ?? '') ?>;
    var input = document.getElementById('buscaGlobalInput');
    var caixa = document.getElementById('buscaGlobalResultados');
    var wrap = document.getElementById('buscaGlobalWrap');
    if (!input) return;

    var timer = null;

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.innerText = s == null ? '' : s;
        return d.innerHTML;
    }

    function renderizar(dados) {
        var temResultado = (dados.campanhas && dados.campanhas.length) || (dados.ongs && dados.ongs.length);
        if (!temResultado) {
            caixa.innerHTML = '<div class="busca-global-vazio">Nenhum resultado encontrado.</div>';
            caixa.classList.add('aberto');
            return;
        }
        var html = '';
        if (dados.campanhas && dados.campanhas.length) {
            html += '<div class="busca-global-grupo-titulo">Campanhas</div>';
            dados.campanhas.forEach(function (c) {
                html += '<a class="busca-global-item" href="' + basePath + 'campanha.php?id=' + c.cd_campanha + '">'
                     + '<span>🎯</span><span>' + escapeHtml(c.titulo) + ' <span style="color:#999;">— ' + escapeHtml(c.nm_ong) + '</span></span></a>';
            });
        }
        if (dados.ongs && dados.ongs.length) {
            html += '<div class="busca-global-grupo-titulo">ONGs</div>';
            dados.ongs.forEach(function (o) {
                var foto = o.foto_perfil ? (basePath + 'uploads/ong_perfil/' + o.foto_perfil) : (basePath + 'assets/img/ong-padrao.svg');
                html += '<a class="busca-global-item" href="' + basePath + 'ong.php?id=' + o.cd_ong + '">'
                     + '<img src="' + foto + '" alt=""><span>' + escapeHtml(o.nm_ong) + ' <span style="color:#999;">— ' + escapeHtml(o.categoria_atuacao || 'Causa social') + '</span></span></a>';
            });
        }
        caixa.innerHTML = html;
        caixa.classList.add('aberto');
    }

    input.addEventListener('input', function () {
        var termo = input.value.trim();
        clearTimeout(timer);
        if (termo.length < 2) {
            caixa.classList.remove('aberto');
            return;
        }
        timer = setTimeout(function () {
            fetch(basePath + 'busca_global.php?q=' + encodeURIComponent(termo))
                .then(function (r) { return r.json(); })
                .then(renderizar)
                .catch(function () { caixa.classList.remove('aberto'); });
        }, 300);
    });

    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) {
            caixa.classList.remove('aberto');
        }
    });
})();
</script>

</body>
</html>
