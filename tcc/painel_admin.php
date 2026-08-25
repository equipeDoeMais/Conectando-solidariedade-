<?php
require_once __DIR__ . '/includes/functions.php';
exigir_tipo('admin');

$admin = usuario_atual();
$secao = $_GET['secao'] ?? 'painel';
$busca = trim($_GET['busca'] ?? '');
$tituloPagina = 'Painel do Administrador';
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-page">
    <div class="dash-wrap">
        <div class="dash-sidebar">
            <a href="?secao=painel" class="sidebar-link <?= $secao === 'painel' ? 'active' : '' ?>">Painel</a>
            <a href="?secao=ongs" class="sidebar-link <?= $secao === 'ongs' ? 'active' : '' ?>">Validar ONGs</a>
            <a href="?secao=campanhas" class="sidebar-link <?= $secao === 'campanhas' ? 'active' : '' ?>">Campanhas</a>
            <a href="?secao=usuarios" class="sidebar-link <?= $secao === 'usuarios' ? 'active' : '' ?>">Usuários</a>
            <a href="?secao=comentarios" class="sidebar-link <?= $secao === 'comentarios' ? 'active' : '' ?>">Comentários</a>
            <a href="logout.php" class="sidebar-link logout">Sair</a>
        </div>

        <div class="dash-content">
        <?php if ($secao === 'painel'): ?>

            <h3 class="section-title">Resumo da Plataforma</h3>
            <?php
            $totalUsuarios = $pdo->query("SELECT COUNT(*) n FROM tb_usuario")->fetch()['n'];
            $totalDoadores = $pdo->query("SELECT COUNT(*) n FROM tb_usuario WHERE tipo_usuario='doador'")->fetch()['n'];
            $totalOngs = $pdo->query("SELECT COUNT(*) n FROM tb_perfil_ong")->fetch()['n'];
            $ongsAprovadas = $pdo->query("SELECT COUNT(*) n FROM tb_perfil_ong WHERE st_validacao='aprovado'")->fetch()['n'];
            $ongsPendentes = $pdo->query("SELECT COUNT(*) n FROM tb_perfil_ong WHERE st_validacao='pendente'")->fetch()['n'];
            $ongsReprovadas = $pdo->query("SELECT COUNT(*) n FROM tb_perfil_ong WHERE st_validacao='reprovado'")->fetch()['n'];
            $totalCampanhas = $pdo->query("SELECT COUNT(*) n FROM tb_campanha")->fetch()['n'];
            $totalCampanhasAtivas = $pdo->query("SELECT COUNT(*) n FROM tb_campanha WHERE status='ativa'")->fetch()['n'];
            $campanhasEncerradas = $pdo->query("SELECT COUNT(*) n FROM tb_campanha WHERE status IN ('concluida','cancelada','suspensa')")->fetch()['n'];
            $totalArrecadado = $pdo->query("SELECT COALESCE(SUM(arrecadado),0) n FROM tb_campanha")->fetch()['n'];
            $totalInteressados = $pdo->query("SELECT COUNT(*) n FROM tb_interesse")->fetch()['n'];
            $totalComentarios = $pdo->query("SELECT COUNT(*) n FROM tb_comentario_ong")->fetch()['n'];
            ?>
            <?php if ($ongsPendentes > 0): ?>
                <div class="alert alert-warning">
                    Existem <strong><?= (int)$ongsPendentes ?></strong> ONG(s) aguardando validação de cadastro.
                    <a href="?secao=ongs" style="color:var(--warning);text-decoration:underline;">Revisar agora</a>
                </div>
            <?php endif; ?>

            <div class="grid grid-4">
                <div class="card card-stat"><h5>Usuários</h5><h2><?= (int)$totalUsuarios ?></h2></div>
                <div class="card card-stat"><h5>Doadores</h5><h2><?= (int)$totalDoadores ?></h2></div>
                <div class="card card-stat"><h5>ONGs Cadastradas</h5><h2><?= (int)$totalOngs ?></h2></div>
                <div class="card card-stat"><h5>ONGs Aprovadas</h5><h2><?= (int)$ongsAprovadas ?></h2></div>
                <div class="card card-stat"><h5>ONGs Pendentes</h5><h2><?= (int)$ongsPendentes ?></h2></div>
                <div class="card card-stat"><h5>ONGs Reprovadas</h5><h2><?= (int)$ongsReprovadas ?></h2></div>
                <div class="card card-stat"><h5>Campanhas (total)</h5><h2><?= (int)$totalCampanhas ?></h2></div>
                <div class="card card-stat"><h5>Campanhas Ativas</h5><h2><?= (int)$totalCampanhasAtivas ?></h2></div>
                <div class="card card-stat"><h5>Campanhas Encerradas</h5><h2><?= (int)$campanhasEncerradas ?></h2></div>
                <div class="card card-stat"><h5>Total Arrecadado</h5><h2 style="font-size:1.4rem;"><?= moeda($totalArrecadado) ?></h2></div>
                <div class="card card-stat"><h5>Pessoas Interessadas</h5><h2><?= (int)$totalInteressados ?></h2></div>
                <div class="card card-stat"><h5>Comentários</h5><h2><?= (int)$totalComentarios ?></h2></div>
            </div>

            <?php
            // --- dados reais do banco para alimentar os gráficos (Chart.js) ---

            // 1) ONGs por situação
            $dadosOngsSituacao = ['aprovado' => (int)$ongsAprovadas, 'pendente' => (int)$ongsPendentes, 'reprovado' => (int)$ongsReprovadas];

            // 2) Doadores cadastrados por mês (últimos 12 meses com dados)
            $doadoresPorMes = $pdo->query(
                "SELECT DATE_FORMAT(dt_cadastro, '%Y-%m') AS mes, COUNT(*) AS total
                 FROM tb_usuario WHERE tipo_usuario = 'doador'
                 GROUP BY mes ORDER BY mes"
            )->fetchAll();

            // 3) ONGs cadastradas por mês (usa dt_cadastro do usuário vinculado)
            $ongsPorMes = $pdo->query(
                "SELECT DATE_FORMAT(u.dt_cadastro, '%Y-%m') AS mes, COUNT(*) AS total
                 FROM tb_perfil_ong o JOIN tb_usuario u ON u.cd_usuario = o.tb_usuario_cd_usuario
                 GROUP BY mes ORDER BY mes"
            )->fetchAll();

            // 4) Campanhas ativas x encerradas (já calculado acima)

            // 5) Valor arrecadado por campanha (top 8)
            $arrecadadoPorCampanha = $pdo->query(
                "SELECT titulo, arrecadado FROM tb_campanha ORDER BY arrecadado DESC LIMIT 8"
            )->fetchAll();

            // 6) Progresso (%) das campanhas ativas
            $progressoCampanhas = $pdo->query(
                "SELECT titulo, meta, arrecadado FROM tb_campanha WHERE status = 'ativa' ORDER BY dt_criacao DESC LIMIT 10"
            )->fetchAll();

            // 7) Interessados por mês
            $interessadosPorMes = $pdo->query(
                "SELECT DATE_FORMAT(dt_criacao, '%Y-%m') AS mes, COUNT(*) AS total
                 FROM tb_interesse GROUP BY mes ORDER BY mes"
            )->fetchAll();

            // 8) Campanhas por categoria de atuação da ONG
            $campanhasPorCategoria = $pdo->query(
                "SELECT COALESCE(NULLIF(o.categoria_atuacao,''), 'Não informado') AS categoria, COUNT(*) AS total
                 FROM tb_campanha c JOIN tb_perfil_ong o ON o.cd_ong = c.tb_perfil_ong_cd_ong
                 GROUP BY categoria ORDER BY total DESC"
            )->fetchAll();

            $jsDados = [
                'ongsSituacao' => $dadosOngsSituacao,
                'doadoresPorMes' => $doadoresPorMes,
                'ongsPorMes' => $ongsPorMes,
                'campanhasStatus' => ['ativa' => (int)$totalCampanhasAtivas, 'encerrada' => (int)$campanhasEncerradas],
                'arrecadadoPorCampanha' => $arrecadadoPorCampanha,
                'progressoCampanhas' => array_map(function ($c) {
                    return ['titulo' => $c['titulo'], 'progresso' => progresso_campanha($c['arrecadado'], $c['meta'])];
                }, $progressoCampanhas),
                'interessadosPorMes' => $interessadosPorMes,
                'campanhasPorCategoria' => $campanhasPorCategoria,
            ];
            ?>

            <h3 class="section-title mt-4">Gráficos e Indicadores</h3>
            <div class="dashboard-charts-grid">
                <div class="chart-card"><h5>ONGs: aprovadas x pendentes x reprovadas</h5><canvas id="graf-ongs-situacao"></canvas></div>
                <div class="chart-card"><h5>Campanhas ativas x encerradas</h5><canvas id="graf-campanhas-status"></canvas></div>
                <div class="chart-card"><h5>Doadores cadastrados ao longo do tempo</h5><canvas id="graf-doadores-tempo"></canvas></div>
                <div class="chart-card"><h5>ONGs cadastradas ao longo do tempo</h5><canvas id="graf-ongs-tempo"></canvas></div>
                <div class="chart-card"><h5>Pessoas interessadas em ajudar (por mês)</h5><canvas id="graf-interessados-tempo"></canvas></div>
                <div class="chart-card"><h5>Distribuição de campanhas por categoria</h5><canvas id="graf-categorias"></canvas></div>
                <div class="chart-card full-width"><h5>Valor arrecadado por campanha</h5><canvas id="graf-arrecadado-campanha"></canvas></div>
                <div class="chart-card full-width"><h5>Progresso das campanhas ativas (%)</h5><canvas id="graf-progresso-campanhas"></canvas></div>
            </div>

            <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
            <script>
            (function () {
                var dados = <?= json_encode($jsDados) ?>;
                var corRoxo = '#8a3eb3', corRoxoEscuro = '#602680', corOuro = '#c9a227', corVerde = '#2e7d32', corVermelho = '#dc3545';
                var paletaCategorias = ['#8a3eb3','#c9a227','#602680','#e2b3ff','#2e7d32','#b8860b','#2a5db0','#dc3545'];

                function meses(lista) { return lista.map(function (i) { return i.mes; }); }
                function totais(lista) { return lista.map(function (i) { return i.total; }); }

                new Chart(document.getElementById('graf-ongs-situacao'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Aprovadas', 'Pendentes', 'Reprovadas'],
                        datasets: [{ data: [dados.ongsSituacao.aprovado, dados.ongsSituacao.pendente, dados.ongsSituacao.reprovado], backgroundColor: [corVerde, corOuro, corVermelho] }]
                    },
                    options: { plugins: { legend: { position: 'bottom' } } }
                });

                new Chart(document.getElementById('graf-campanhas-status'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Ativas', 'Encerradas'],
                        datasets: [{ data: [dados.campanhasStatus.ativa, dados.campanhasStatus.encerrada], backgroundColor: [corRoxo, '#ccc'] }]
                    },
                    options: { plugins: { legend: { position: 'bottom' } } }
                });

                new Chart(document.getElementById('graf-doadores-tempo'), {
                    type: 'line',
                    data: { labels: meses(dados.doadoresPorMes), datasets: [{ label: 'Doadores', data: totais(dados.doadoresPorMes), borderColor: corRoxo, backgroundColor: 'rgba(138,62,179,.15)', fill: true, tension: .3 }] },
                    options: { plugins: { legend: { display: false } } }
                });

                new Chart(document.getElementById('graf-ongs-tempo'), {
                    type: 'line',
                    data: { labels: meses(dados.ongsPorMes), datasets: [{ label: 'ONGs', data: totais(dados.ongsPorMes), borderColor: corRoxoEscuro, backgroundColor: 'rgba(96,38,128,.15)', fill: true, tension: .3 }] },
                    options: { plugins: { legend: { display: false } } }
                });

                new Chart(document.getElementById('graf-interessados-tempo'), {
                    type: 'bar',
                    data: { labels: meses(dados.interessadosPorMes), datasets: [{ label: 'Interessados', data: totais(dados.interessadosPorMes), backgroundColor: corOuro }] },
                    options: { plugins: { legend: { display: false } } }
                });

                new Chart(document.getElementById('graf-categorias'), {
                    type: 'pie',
                    data: {
                        labels: dados.campanhasPorCategoria.map(function (c) { return c.categoria; }),
                        datasets: [{ data: dados.campanhasPorCategoria.map(function (c) { return c.total; }), backgroundColor: paletaCategorias }]
                    },
                    options: { plugins: { legend: { position: 'bottom' } } }
                });

                new Chart(document.getElementById('graf-arrecadado-campanha'), {
                    type: 'bar',
                    data: {
                        labels: dados.arrecadadoPorCampanha.map(function (c) { return c.titulo; }),
                        datasets: [{ label: 'Arrecadado (R$)', data: dados.arrecadadoPorCampanha.map(function (c) { return c.arrecadado; }), backgroundColor: corRoxo }]
                    },
                    options: { plugins: { legend: { display: false } }, indexAxis: 'y' }
                });

                new Chart(document.getElementById('graf-progresso-campanhas'), {
                    type: 'bar',
                    data: {
                        labels: dados.progressoCampanhas.map(function (c) { return c.titulo; }),
                        datasets: [{ label: 'Progresso (%)', data: dados.progressoCampanhas.map(function (c) { return c.progresso; }), backgroundColor: corOuro }]
                    },
                    options: { plugins: { legend: { display: false } }, scales: { y: { max: 100 } } }
                });
            })();
            </script>

        <?php elseif ($secao === 'ongs'): ?>

            <h3 class="section-title">Validação de ONGs</h3>

            <form method="GET" class="flex gap-1 mb-3" style="max-width:420px;">
                <input type="hidden" name="secao" value="ongs">
                <input type="text" name="busca" class="field" style="margin-bottom:0;" placeholder="Buscar por nome, CNPJ, categoria ou e-mail" value="<?= h($busca) ?>">
                <button type="submit" class="btn btn-outline">Buscar</button>
            </form>

            <?php
            $sql = "SELECT o.*, u.email, u.telefone, u.dt_cadastro,
                        (SELECT COUNT(*) FROM tb_campanha c WHERE c.tb_perfil_ong_cd_ong = o.cd_ong) AS total_campanhas,
                        (SELECT COUNT(*) FROM tb_campanha c WHERE c.tb_perfil_ong_cd_ong = o.cd_ong AND c.status='ativa') AS campanhas_ativas
                     FROM tb_perfil_ong o
                     JOIN tb_usuario u ON u.cd_usuario = o.tb_usuario_cd_usuario";
            $params = [];
            if ($busca !== '') {
                $sql .= " WHERE (o.nm_ong LIKE ? OR o.cnpj_ong LIKE ? OR o.categoria_atuacao LIKE ? OR u.email LIKE ?)";
                $like = "%$busca%";
                $params = [$like, $like, $like, $like];
            }
            $sql .= " ORDER BY FIELD(o.st_validacao,'pendente','aprovado','reprovado'), o.nm_ong";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $ongs = $stmt->fetchAll();

            $pendentesPrimeiro = array_filter($ongs, fn($o) => $o['st_validacao'] === 'pendente');
            ?>
            <?php if (!empty($pendentesPrimeiro)): ?>
                <div class="alert alert-warning"><?= count($pendentesPrimeiro) ?> ONG(s) aguardando análise. Confira os detalhes completos antes de aprovar ou rejeitar.</div>
            <?php endif; ?>

            <div class="ong-validacao-grid">
                <?php if (empty($ongs)): ?>
                    <p class="empty-state">Nenhuma ONG encontrada.</p>
                <?php endif; ?>
                <?php foreach ($ongs as $o): ?>
                    <div class="card ong-validacao-card">
                        <div class="ong-validacao-topo">
                            <img src="<?= $o['foto_perfil'] ? h('uploads/ong_perfil/' . $o['foto_perfil']) : 'assets/img/ong-padrao.svg' ?>" alt="Logo de <?= h($o['nm_ong']) ?>">
                            <div>
                                <strong style="display:block;color:var(--purple-dark);"><?= h($o['nm_ong']) ?></strong>
                                <span class="badge badge-<?= $o['st_validacao']==='aprovado'?'success':($o['st_validacao']==='pendente'?'warning':'danger') ?>"><?= ucfirst($o['st_validacao']) ?></span>
                            </div>
                        </div>
                        <div class="ong-validacao-info">
                            <strong>CNPJ:</strong> <?= h($o['cnpj_ong']) ?><br>
                            <strong>E-mail:</strong> <?= h($o['email']) ?><br>
                            <strong>Categoria:</strong> <?= h($o['categoria_atuacao'] ?: '-') ?><br>
                            <strong>Cidade:</strong> <?= h($o['cidade'] ?: '-') ?><br>
                            <strong>Cadastro:</strong> <?= data_br($o['dt_cadastro']) ?>
                        </div>
                        <div class="flex gap-1 flex-wrap">
                            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modal-ong-<?= (int)$o['cd_ong'] ?>').classList.add('aberto')">Ver detalhes</button>
                            <?php if ($o['st_validacao'] !== 'aprovado'): ?>
                                <?php botao_acao('actions/ong_validar.php', ['id' => $o['cd_ong'], 'status' => 'aprovado'], 'Aprovar', 'btn btn-purple btn-sm'); ?>
                            <?php endif; ?>
                            <?php if ($o['st_validacao'] !== 'reprovado'): ?>
                                <?php botao_acao('actions/ong_validar.php', ['id' => $o['cd_ong'], 'status' => 'reprovado'], 'Reprovar', 'btn btn-danger btn-sm', 'Reprovar esta ONG? As campanhas ativas dela serão desabilitadas automaticamente.'); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="modal-ong-<?= (int)$o['cd_ong'] ?>" class="modal-fundo" onclick="if(event.target===this)this.classList.remove('aberto')">
                        <div class="modal-caixa">
                            <button type="button" class="modal-fechar" onclick="this.closest('.modal-fundo').classList.remove('aberto')">&times;</button>
                            <div class="ong-validacao-topo">
                                <img src="<?= $o['foto_perfil'] ? h('uploads/ong_perfil/' . $o['foto_perfil']) : 'assets/img/ong-padrao.svg' ?>" alt="Logo de <?= h($o['nm_ong']) ?>" style="width:76px;height:76px;">
                                <div>
                                    <h3 class="fw-bold" style="color:var(--purple-dark);margin:0;"><?= h($o['nm_ong']) ?></h3>
                                    <span class="badge badge-<?= $o['st_validacao']==='aprovado'?'success':($o['st_validacao']==='pendente'?'warning':'danger') ?>"><?= ucfirst($o['st_validacao']) ?></span>
                                </div>
                            </div>
                            <dl class="detalhe-lista">
                                <dt>CNPJ</dt><dd><?= h($o['cnpj_ong']) ?></dd>
                                <dt>E-mail de login</dt><dd><?= h($o['email']) ?></dd>
                                <dt>E-mail público</dt><dd><?= h($o['email_contato'] ?: '-') ?></dd>
                                <dt>Telefone</dt><dd><?= h($o['nr_telefone'] ?: $o['telefone'] ?: '-') ?></dd>
                                <dt>WhatsApp</dt><dd><?= h($o['whatsapp'] ?: '-') ?></dd>
                                <dt>Categoria</dt><dd><?= h($o['categoria_atuacao'] ?: '-') ?></dd>
                                <dt>Cidade</dt><dd><?= h($o['cidade'] ?: '-') ?></dd>
                                <dt>Endereço</dt><dd><?= h($o['cep_endereco'] ?: '-') ?><?= $o['nr_endereco'] ? ', nº ' . h($o['nr_endereco']) : '' ?></dd>
                                <dt>Instagram</dt><dd><?= h($o['instagram'] ?: '-') ?></dd>
                                <dt>Facebook</dt><dd><?= h($o['facebook'] ?: '-') ?></dd>
                                <dt>Site</dt><dd><?= h($o['site'] ?: '-') ?></dd>
                                <dt>Cadastro em</dt><dd><?= data_br($o['dt_cadastro'], true) ?></dd>
                                <dt>Campanhas</dt><dd><?= (int)$o['campanhas_ativas'] ?> ativa(s) de <?= (int)$o['total_campanhas'] ?> no total</dd>
                            </dl>
                            <?php if (!empty($o['sobre_ong'])): ?>
                                <p><strong>Sobre a ONG:</strong><br><?= h($o['sobre_ong']) ?></p>
                            <?php endif; ?>
                            <div class="flex gap-1 flex-wrap mt-2">
                                <?php if ($o['st_validacao'] !== 'aprovado'): ?>
                                    <?php botao_acao('actions/ong_validar.php', ['id' => $o['cd_ong'], 'status' => 'aprovado'], 'Aprovar', 'btn btn-purple btn-sm'); ?>
                                <?php endif; ?>
                                <?php if ($o['st_validacao'] !== 'reprovado'): ?>
                                    <?php botao_acao('actions/ong_validar.php', ['id' => $o['cd_ong'], 'status' => 'reprovado'], 'Reprovar', 'btn btn-danger btn-sm', 'Reprovar esta ONG? As campanhas ativas dela serão desabilitadas automaticamente.'); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($secao === 'comentarios'): ?>

            <h3 class="section-title">Moderação de Comentários</h3>
            <?php
            $stmt = $pdo->query(
                "SELECT cm.*, u.nm_usuario, o.nm_ong FROM tb_comentario_ong cm
                 JOIN tb_usuario u ON u.cd_usuario = cm.cd_usuario
                 JOIN tb_perfil_ong o ON o.cd_ong = cm.cd_ong
                 ORDER BY cm.dt_criacao DESC"
            );
            $todosComentarios = $stmt->fetchAll();
            ?>
            <?php if (empty($todosComentarios)): ?>
                <p class="empty-state">Nenhum comentário publicado ainda.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Autor</th><th>ONG</th><th>Comentário</th><th>Data</th><th>Ação</th></tr></thead>
                        <tbody>
                        <?php foreach ($todosComentarios as $cm): ?>
                            <tr>
                                <td><?= h($cm['nm_usuario']) ?></td>
                                <td><a href="ong.php?id=<?= (int)$cm['cd_ong'] ?>" target="_blank" style="color:var(--purple-main);font-weight:700;"><?= h($cm['nm_ong']) ?></a></td>
                                <td class="small"><?= h(mb_strimwidth($cm['comentario'], 0, 100, '...')) ?></td>
                                <td><?= data_br($cm['dt_criacao'], true) ?></td>
                                <td><?php botao_acao('actions/comentario_ong_moderar.php', ['id' => $cm['cd_comentario']], 'Remover', 'btn btn-danger btn-sm', 'Remover este comentário?'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        <?php elseif ($secao === 'campanhas'): ?>

            <h3 class="section-title">Campanhas da Plataforma</h3>

            <form method="GET" class="flex gap-1 mb-3 flex-wrap" style="max-width:600px;">
                <input type="hidden" name="secao" value="campanhas">
                <input type="text" name="busca" class="field" style="margin-bottom:0;flex:1;" placeholder="Buscar por título ou ONG" value="<?= h($busca) ?>">
                <select name="status" class="field" style="margin-bottom:0;width:auto;">
                    <?php $statusFiltro = $_GET['status'] ?? ''; ?>
                    <option value="">Todos os status</option>
                    <option value="ativa" <?= $statusFiltro==='ativa'?'selected':'' ?>>Ativas</option>
                    <option value="concluida" <?= $statusFiltro==='concluida'?'selected':'' ?>>Concluídas</option>
                    <option value="cancelada" <?= $statusFiltro==='cancelada'?'selected':'' ?>>Canceladas</option>
                    <option value="suspensa" <?= $statusFiltro==='suspensa'?'selected':'' ?>>Suspensas (ONG reprovada)</option>
                </select>
                <button type="submit" class="btn btn-outline">Buscar</button>
            </form>

            <?php
            $sql = "SELECT c.*, o.nm_ong, o.st_validacao FROM tb_campanha c
                    JOIN tb_perfil_ong o ON o.cd_ong = c.tb_perfil_ong_cd_ong WHERE 1=1";
            $params = [];
            if ($busca !== '') {
                $sql .= " AND (c.titulo LIKE ? OR o.nm_ong LIKE ?)";
                $like = "%$busca%";
                $params[] = $like; $params[] = $like;
            }
            if (!empty($_GET['status']) && in_array($_GET['status'], ['ativa','concluida','cancelada','suspensa'], true)) {
                $sql .= " AND c.status = ?";
                $params[] = $_GET['status'];
            }
            $sql .= " ORDER BY c.dt_criacao DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $campanhasAdmin = $stmt->fetchAll();
            $badgesStatus = ['ativa'=>'success','concluida'=>'info','cancelada'=>'muted','suspensa'=>'danger'];
            ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Campanha</th><th>ONG</th><th>Meta</th><th>Status</th><th>Criada em</th></tr></thead>
                    <tbody>
                    <?php if (empty($campanhasAdmin)): ?>
                        <tr><td colspan="5" class="empty-state">Nenhuma campanha encontrada.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($campanhasAdmin as $c): ?>
                        <tr>
                            <td><a href="campanha.php?id=<?= (int)$c['cd_campanha'] ?>" target="_blank" style="color:var(--purple-main);font-weight:700;"><?= h($c['titulo']) ?></a></td>
                            <td><?= h($c['nm_ong']) ?><?= $c['st_validacao']!=='aprovado' ? ' <span class="badge badge-danger">ONG '.h($c['st_validacao']).'</span>' : '' ?></td>
                            <td><?= moeda($c['meta']) ?></td>
                            <td><span class="badge badge-<?= $badgesStatus[$c['status']] ?? 'info' ?>"><?= ucfirst($c['status']) ?></span></td>
                            <td><?= data_br($c['dt_criacao']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($secao === 'usuarios'): ?>

            <h3 class="section-title">Usuários da Plataforma</h3>

            <form method="GET" class="flex gap-1 mb-3" style="max-width:420px;">
                <input type="hidden" name="secao" value="usuarios">
                <input type="text" name="busca" class="field" style="margin-bottom:0;" placeholder="Buscar por nome ou e-mail" value="<?= h($busca) ?>">
                <button type="submit" class="btn btn-outline">Buscar</button>
            </form>

            <?php
            $sql = "SELECT * FROM tb_usuario WHERE 1=1";
            $params = [];
            if ($busca !== '') {
                $sql .= " AND (nm_usuario LIKE ? OR email LIKE ?)";
                $like = "%$busca%";
                $params = [$like, $like];
            }
            $sql .= " ORDER BY FIELD(tipo_usuario,'ong','doador','admin'), nm_usuario";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $usuarios = $stmt->fetchAll();
            ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nome</th><th>E-mail</th><th>Tipo</th><th>Cadastro</th><th>Status</th><th>Ações</th></tr></thead>
                    <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr><td colspan="6" class="empty-state">Nenhum usuário encontrado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= h($u['nm_usuario']) ?></td>
                            <td><?= h($u['email']) ?></td>
                            <td><span class="badge badge-info"><?= ucfirst($u['tipo_usuario']) ?></span></td>
                            <td><?= data_br($u['dt_cadastro']) ?></td>
                            <td><span class="badge badge-<?= $u['status_conta']==='ativo'?'success':($u['status_conta']==='inativo'?'muted':'danger') ?>"><?= ucfirst($u['status_conta']) ?></span></td>
                            <td>
                                <?php if ((int)$u['cd_usuario'] === (int)$admin['cd_usuario']): ?>
                                    <span class="small text-muted">Sua conta</span>
                                <?php else: ?>
                                    <?php if ($u['status_conta'] !== 'ativo'): ?>
                                        <?php botao_acao('actions/usuario_status.php', ['id' => $u['cd_usuario'], 'status' => 'ativo'], 'Ativar', 'btn btn-purple btn-sm'); ?>
                                    <?php endif; ?>
                                    <?php if ($u['status_conta'] !== 'bloqueado'): ?>
                                        <?php botao_acao('actions/usuario_status.php', ['id' => $u['cd_usuario'], 'status' => 'bloqueado'], 'Bloquear', 'btn btn-danger btn-sm', 'Bloquear este usuário?'); ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
