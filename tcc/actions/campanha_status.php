<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=campanhas');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!in_array($status, ['ativa', 'concluida', 'cancelada'], true)) {
    flash('Status inválido.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

// Uma ONG reprovada não pode reativar (nem manter ativa) nenhuma campanha.
if ($status === 'ativa' && $ong['st_validacao'] !== 'aprovado') {
    flash('Sua ONG precisa estar aprovada pelo administrador para ativar campanhas.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

$stmt = $pdo->prepare('UPDATE tb_campanha SET status = ? WHERE cd_campanha = ? AND tb_perfil_ong_cd_ong = ?');
$stmt->execute([$status, $id, $ong['cd_ong']]);

flash('Status da campanha atualizado!', 'success');
redirecionar('../painel_ong.php?secao=campanhas');
