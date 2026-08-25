<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=documentos');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!in_array($status, ['aprovado', 'reprovado', 'pendente'], true)) {
    flash('Status inválido.', 'danger');
    redirecionar('../painel_ong.php?secao=documentos');
}

$stmt = $pdo->prepare(
    'UPDATE tb_documento doc
     JOIN tb_assistido a ON a.cd_assistido = doc.tb_assistido_cd_assistido
     SET doc.status = ?
     WHERE doc.cd_documento = ? AND a.tb_perfil_ong_cd_ong = ?'
);
$stmt->execute([$status, $id, $ong['cd_ong']]);

flash('Status do documento atualizado!', 'success');
redirecionar('../painel_ong.php?secao=documentos');
