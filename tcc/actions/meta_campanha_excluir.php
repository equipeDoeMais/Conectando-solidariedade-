<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=campanhas');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$cdMeta = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT m.* FROM tb_meta_campanha m
     JOIN tb_campanha c ON c.cd_campanha = m.cd_campanha
     WHERE m.cd_meta = ? AND c.tb_perfil_ong_cd_ong = ?'
);
$stmt->execute([$cdMeta, $ong['cd_ong']]);
$meta = $stmt->fetch();

if (!$meta) {
    flash('Meta não encontrada.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

$cdCampanha = $meta['cd_campanha'];

try {
    $stmt = $pdo->prepare('DELETE FROM tb_meta_campanha WHERE cd_meta = ?');
    $stmt->execute([$cdMeta]);

    // se a meta financeira foi removida, zera o valor exibido nas listagens
    if ($meta['tipo_meta'] === 'dinheiro') {
        $stmt = $pdo->prepare('UPDATE tb_campanha SET meta = 0, arrecadado = 0 WHERE cd_campanha = ?');
        $stmt->execute([$cdCampanha]);
    }

    flash('Meta removida.', 'success');
} catch (Exception $e) {
    flash('Não foi possível remover a meta.', 'danger');
}

redirecionar('../painel_ong.php?secao=campanhas&campanha=' . $cdCampanha);
