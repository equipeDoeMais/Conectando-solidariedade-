<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('doador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../ongs.php');
validar_csrf();

$usuario = usuario_atual();
$cdOng = (int)($_POST['cd_ong'] ?? 0);
$cdComentario = (int)($_POST['cd_comentario'] ?? 0); // >0 quando é uma edição
$comentario = trim($_POST['comentario'] ?? '');

// confirma que a ONG existe e está aprovada (não faz sentido comentar em ONG não visível)
$stmt = $pdo->prepare("SELECT cd_ong FROM tb_perfil_ong WHERE cd_ong = ? AND st_validacao = 'aprovado'");
$stmt->execute([$cdOng]);
if (!$stmt->fetch()) {
    flash('ONG não encontrada.', 'danger');
    redirecionar('../ongs.php');
}

if ($comentario === '') {
    flash('Escreva um comentário antes de enviar.', 'danger');
    redirecionar('../ong.php?id=' . $cdOng . '#comentarios');
}
if (mb_strlen($comentario) > 1000) {
    $comentario = mb_substr($comentario, 0, 1000);
}
// proteção básica contra spam/HTML malicioso: o conteúdo é sempre tratado
// como texto puro e escapado com h() na exibição (nunca é impresso como HTML).
$comentario = strip_tags($comentario);
if ($comentario === '') {
    flash('Comentário inválido.', 'danger');
    redirecionar('../ong.php?id=' . $cdOng . '#comentarios');
}

try {
    if ($cdComentario > 0) {
        // só o autor pode editar o próprio comentário
        $stmt = $pdo->prepare('UPDATE tb_comentario_ong SET comentario = ? WHERE cd_comentario = ? AND cd_usuario = ? AND cd_ong = ?');
        $stmt->execute([$comentario, $cdComentario, $usuario['cd_usuario'], $cdOng]);
        if ($stmt->rowCount() === 0) {
            throw new Exception('Comentário não encontrado ou você não tem permissão para editá-lo.');
        }
        flash('Comentário atualizado!', 'success');
    } else {
        // um doador só pode ter um comentário por ONG (evita spam de comentários repetidos)
        $stmt = $pdo->prepare('SELECT cd_comentario FROM tb_comentario_ong WHERE cd_ong = ? AND cd_usuario = ?');
        $stmt->execute([$cdOng, $usuario['cd_usuario']]);
        $existente = $stmt->fetch();
        if ($existente) {
            $stmt = $pdo->prepare('UPDATE tb_comentario_ong SET comentario = ? WHERE cd_comentario = ?');
            $stmt->execute([$comentario, $existente['cd_comentario']]);
            flash('Comentário atualizado!', 'success');
        } else {
            $stmt = $pdo->prepare('INSERT INTO tb_comentario_ong (cd_ong, cd_usuario, comentario) VALUES (?, ?, ?)');
            $stmt->execute([$cdOng, $usuario['cd_usuario'], $comentario]);
            flash('Comentário publicado!', 'success');
        }
    }
} catch (Exception $e) {
    flash($e->getMessage() ?: 'Não foi possível salvar o comentário.', 'danger');
}

redirecionar('../ong.php?id=' . $cdOng . '#comentarios');
