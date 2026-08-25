<?php
require_once __DIR__ . '/includes/functions.php';
$tituloPagina = 'Campanhas';
$basePath = '';

$busca = trim($_GET['busca'] ?? '');

$sql = "SELECT c.*, o.nm_ong, o.categoria_atuacao FROM tb_campanha c
        JOIN tb_perfil_ong o ON o.cd_ong = c.tb_perfil_ong_cd_ong
        WHERE c.status = 'ativa' AND o.st_validacao = 'aprovado'";
$params = [];
if ($busca !== '') {
    $sql .= " AND (c.titulo LIKE ? OR o.nm_ong LIKE ? OR o.categoria_atuacao LIKE ?)";
    $like = "%$busca%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY c.dt_criacao DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$campanhas = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="container-page">
    <h3 class="section-title">Campanhas ativas</h3>

    <form method="GET" class="flex gap-1 mb-4" style="max-width:500px;">
        <input type="text" name="busca" class="field" style="margin-bottom:0;" placeholder="Buscar por título, ONG ou categoria..." value="<?= h($busca) ?>">
        <button type="submit" class="btn btn-purple">Buscar</button>
    </form>

    <div class="grid grid-3">
        <?php if (empty($campanhas)): ?>
            <p class="empty-state">Nenhuma campanha encontrada.</p>
        <?php endif; ?>
        <?php foreach ($campanhas as $c): ?>
            <div class="card campanha-card">
                <span class="ong-tag"><?= h($c['nm_ong']) ?></span>
                <h3><?= h($c['titulo']) ?></h3>
                <p><?= h(mb_strimwidth($c['descricao'], 0, 110, '...')) ?></p>
                <div class="progress-outer"><div class="progress-inner" style="width:<?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%"></div></div>
                <div class="progress-meta">
                    <span><?= moeda($c['arrecadado']) ?> de <?= moeda($c['meta']) ?></span>
                    <span><?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%</span>
                </div>
                <a href="campanha.php?id=<?= (int)$c['cd_campanha'] ?>" class="btn btn-purple btn-block">QUERO AJUDAR</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
