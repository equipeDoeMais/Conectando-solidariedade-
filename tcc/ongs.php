<?php
require_once __DIR__ . '/includes/functions.php';
$tituloPagina = 'ONGs';
$basePath = '';

$busca = trim($_GET['busca'] ?? '');
$sql = "SELECT o.*,
        (SELECT COUNT(*) FROM tb_campanha c WHERE c.tb_perfil_ong_cd_ong = o.cd_ong AND c.status='ativa') AS total_campanhas
        FROM tb_perfil_ong o WHERE o.st_validacao = 'aprovado'";
$params = [];
if ($busca !== '') {
    $sql .= " AND (o.nm_ong LIKE ? OR o.categoria_atuacao LIKE ? OR o.cidade LIKE ?)";
    $like = "%$busca%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY o.nm_ong";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ongs = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="container-page">
    <h3 class="section-title">ONGs parceiras</h3>

    <form method="GET" class="flex gap-1 mb-4" style="max-width:500px;">
        <input type="text" name="busca" class="field" style="margin-bottom:0;" placeholder="Buscar por nome, categoria ou cidade..." value="<?= h($busca) ?>">
        <button type="submit" class="btn btn-purple">Buscar</button>
    </form>

    <div class="grid grid-3">
        <?php if (empty($ongs)): ?>
            <p class="empty-state">Nenhuma ONG encontrada.</p>
        <?php endif; ?>
        <?php foreach ($ongs as $o): ?>
            <div class="card campanha-card">
                <div class="flex gap-1" style="align-items:center;">
                    <img src="<?= $o['foto_perfil'] ? h('uploads/ong_perfil/' . $o['foto_perfil']) : 'assets/img/ong-padrao.svg' ?>" alt="Foto de <?= h($o['nm_ong']) ?>" class="ong-card-foto">
                    <span class="categoria-pill"><?= h($o['categoria_atuacao'] ?: 'Causa social') ?></span>
                </div>
                <h3><?= h($o['nm_ong']) ?></h3>
                <p><?= (int)$o['total_campanhas'] ?> campanha(s) ativa(s)<?= $o['cidade'] ? ' · ' . h($o['cidade']) : '' ?></p>
                <a href="ong.php?id=<?= (int)$o['cd_ong'] ?>" class="btn btn-outline btn-block">VER PERFIL</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
