<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=interessados');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['id'] ?? 0);
$statusValidos = ['novo', 'em_contato', 'concluido', 'sem_retorno'];
$status = in_array($_POST['status'] ?? '', $statusValidos, true) ? $_POST['status'] : null;

if (!$status) {
    flash('Status inválido.', 'danger');
    redirecionar('../painel_ong.php?secao=interessados');
}

$stmt = $pdo->prepare('SELECT cd_interesse FROM tb_interesse WHERE cd_interesse = ? AND fk_cd_ong = ?');
$stmt->execute([$id, $ong['cd_ong']]);

if (!$stmt->fetch()) {
    flash('Registro não encontrado.', 'danger');
    redirecionar('../painel_ong.php?secao=interessados');
}

try {
    $stmt = $pdo->prepare('UPDATE tb_interesse SET status = ? WHERE cd_interesse = ?');
    $stmt->execute([$status, $id]);
    flash('Status atualizado.', 'success');
} catch (Exception $e) {
    flash('Não foi possível atualizar o status. Tente novamente.', 'danger');
}

redirecionar('../painel_ong.php?secao=interessados');
