<?php
require_once __DIR__ . '/includes/functions.php';
$tituloPagina = 'Início';
$basePath = '';

$campanhas = $pdo->query(
    "SELECT c.*, o.nm_ong FROM tb_campanha c
     JOIN tb_perfil_ong o ON o.cd_ong = c.tb_perfil_ong_cd_ong
     WHERE c.status = 'ativa' AND o.st_validacao = 'aprovado'
     ORDER BY c.dt_criacao DESC LIMIT 3"
)->fetchAll();

$totalOngs = $pdo->query("SELECT COUNT(*) AS n FROM tb_perfil_ong WHERE st_validacao = 'aprovado'")->fetch()['n'];
$totalInteressados = $pdo->query("SELECT COUNT(*) AS n FROM tb_interesse")->fetch()['n'];
$totalAssistidos = $pdo->query("SELECT COUNT(*) AS n FROM tb_assistido WHERE st_assistido = 1")->fetch()['n'];

require __DIR__ . '/includes/header.php';
?>

<div class="container-page">
    <div class="hero">
        <div class="hero-text">
            <h5>SEJA BEM-VINDO!</h5>
            <h1>CONECTANDO VIDAS!</h1>
            <p class="text-muted mb-3">Uma plataforma que conecta ONGs e doadores. Cadastre sua instituição, crie
                campanhas de arrecadação, ou escolha uma causa e ajude quem mais precisa.</p>
            <div class="flex gap-1">
                <?php if (!usuario_logado()): ?>
                    <a href="cadastro.php?tipo=doador" class="btn btn-purple">ENCONTRAR UMA CAUSA</a>
                    <a href="cadastro.php?tipo=ong" class="btn btn-outline">SOU UMA ONG</a>
                <?php else: ?>
                    <a href="campanhas.php" class="btn btn-purple">VER CAMPANHAS</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-logo">
            <img src="assets/img/logo.jpeg" alt="Conectando Solidariedade">
        </div>
    </div>

    <div class="grid grid-3 mb-4">
        <div class="card card-stat text-center">
            <h5>ONGs cadastradas</h5>
            <h2><?= (int)$totalOngs ?></h2>
        </div>
        <div class="card card-stat text-center">
            <h5>Pessoas conectadas a ONGs</h5>
            <h2><?= (int)$totalInteressados ?></h2>
        </div>
        <div class="card card-stat text-center">
            <h5>Pessoas assistidas</h5>
            <h2><?= (int)$totalAssistidos ?></h2>
        </div>
    </div>

    <div class="flex-between mb-2">
        <h3 class="section-title" style="margin-bottom:0;">Campanhas em destaque</h3>
        <a href="campanhas.php" class="small fw-bold" style="color:var(--purple-main);">Ver todas &rarr;</a>
    </div>

    <div class="grid grid-3">
        <?php if (empty($campanhas)): ?>
            <p class="empty-state">Nenhuma campanha ativa no momento.</p>
        <?php endif; ?>
        <?php foreach ($campanhas as $c): ?>
            <div class="card campanha-card">
                <span class="ong-tag"><?= h($c['nm_ong']) ?></span>
                <h3><?= h($c['titulo']) ?></h3>
                <p><?= h(mb_strimwidth($c['descricao'], 0, 110, '...')) ?></p>
                <div class="progress-outer"><div class="progress-inner" style="width:<?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%"></div></div>
                <div class="progress-meta">
                    <span><?= moeda($c['arrecadado']) ?> arrecadado</span>
                    <span><?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%</span>
                </div>
                <a href="campanha.php?id=<?= (int)$c['cd_campanha'] ?>" class="btn btn-purple btn-block">QUERO AJUDAR</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
