<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('doador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../ongs.php');
validar_csrf();

$usuario = usuario_atual();
$cdComentario = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT cd_ong FROM tb_comentario_ong WHERE cd_comentario = ? AND cd_usuario = ?');
$stmt->execute([$cdComentario, $usuario['cd_usuario']]);
$comentario = $stmt->fetch();

if (!$comentario) {
    flash('Comentário não encontrado ou você não tem permissão para excluí-lo.', 'danger');
    redirecionar('../ongs.php');
}

$stmt = $pdo->prepare('DELETE FROM tb_comentario_ong WHERE cd_comentario = ? AND cd_usuario = ?');
$stmt->execute([$cdComentario, $usuario['cd_usuario']]);

flash('Comentário excluído.', 'success');
redirecionar('../ong.php?id=' . $comentario['cd_ong'] . '#comentarios');
