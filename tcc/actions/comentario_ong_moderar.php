<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_admin.php');
validar_csrf();

$cdComentario = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT cd_ong FROM tb_comentario_ong WHERE cd_comentario = ?');
$stmt->execute([$cdComentario]);
$comentario = $stmt->fetch();

if (!$comentario) {
    flash('Comentário não encontrado.', 'danger');
    redirecionar('../painel_admin.php?secao=comentarios');
}

$stmt = $pdo->prepare('DELETE FROM tb_comentario_ong WHERE cd_comentario = ?');
$stmt->execute([$cdComentario]);

flash('Comentário removido pela moderação.', 'success');
redirecionar('../painel_admin.php?secao=comentarios');
