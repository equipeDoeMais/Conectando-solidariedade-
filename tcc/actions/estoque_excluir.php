<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=estoque');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM tb_estoque WHERE cd_item = ? AND tb_perfil_ong_cd_ong = ?');
    $stmt->execute([$id, $ong['cd_ong']]);
    flash('Item removido do estoque.', 'success');
} catch (PDOException $e) {
    flash('Não é possível excluir: este item possui entregas vinculadas.', 'danger');
}

redirecionar('../painel_ong.php?secao=estoque');
