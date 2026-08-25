<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=entregas');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'UPDATE tb_entrega e
     JOIN tb_estoque i ON i.cd_item = e.tb_estoque_cd_item
     SET e.confirmado = 1
     WHERE e.cd_entrega = ? AND i.tb_perfil_ong_cd_ong = ?'
);
$stmt->execute([$id, $ong['cd_ong']]);

flash('Entrega confirmada!', 'success');
redirecionar('../painel_ong.php?secao=entregas');
