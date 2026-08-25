<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_admin.php?secao=usuarios');
validar_csrf();

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$admin = usuario_atual();

if (!in_array($status, ['ativo', 'inativo', 'bloqueado'], true)) {
    flash('Status inválido.', 'danger');
    redirecionar('../painel_admin.php?secao=usuarios');
}
if ($id === (int)$admin['cd_usuario']) {
    flash('Você não pode alterar o status da sua própria conta de administrador.', 'danger');
    redirecionar('../painel_admin.php?secao=usuarios');
}

$stmt = $pdo->prepare('UPDATE tb_usuario SET status_conta = ? WHERE cd_usuario = ?');
$stmt->execute([$status, $id]);

flash('Status do usuário atualizado!', 'success');
redirecionar('../painel_admin.php?secao=usuarios');
