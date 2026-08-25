<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=galeria');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM tb_galeria_ong WHERE cd_foto = ? AND tb_perfil_ong_cd_ong = ?');
$stmt->execute([$id, $ong['cd_ong']]);
$foto = $stmt->fetch();

if (!$foto) {
    flash('Foto não encontrada.', 'danger');
    redirecionar('../painel_ong.php?secao=galeria');
}

try {
    $stmt = $pdo->prepare('DELETE FROM tb_galeria_ong WHERE cd_foto = ? AND tb_perfil_ong_cd_ong = ?');
    $stmt->execute([$id, $ong['cd_ong']]);
    remover_arquivo_imagem(__DIR__ . '/../uploads/ong_galeria', $foto['arquivo']);
    flash('Foto removida da galeria.', 'success');
} catch (PDOException $e) {
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível remover a foto. Tente novamente.', 'danger');
}

redirecionar('../painel_ong.php?secao=galeria');
