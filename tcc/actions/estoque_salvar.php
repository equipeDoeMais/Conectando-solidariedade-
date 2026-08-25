<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['cd_item'] ?? 0);
$nome = trim($_POST['nome_item'] ?? '');
$quantidade = (int)($_POST['quantidade'] ?? 0);
$validade = trim($_POST['validade'] ?? '');
$validade = $validade === '' ? null : $validade;

if ($nome === '' || $quantidade < 0) {
    flash('Preencha os dados do item corretamente.', 'danger');
    redirecionar('../painel_ong.php?secao=estoque');
}

if ($id > 0) {
    // garante que o item pertence à ONG logada
    $stmt = $pdo->prepare('UPDATE tb_estoque SET nome_item=?, quantidade=?, validade=? WHERE cd_item=? AND tb_perfil_ong_cd_ong=?');
    $stmt->execute([$nome, $quantidade, $validade, $id, $ong['cd_ong']]);
    flash('Item de estoque atualizado!', 'success');
} else {
    $stmt = $pdo->prepare('INSERT INTO tb_estoque (nome_item, quantidade, validade, tb_perfil_ong_cd_ong) VALUES (?, ?, ?, ?)');
    $stmt->execute([$nome, $quantidade, $validade, $ong['cd_ong']]);
    flash('Item adicionado ao estoque!', 'success');
}

redirecionar('../painel_ong.php?secao=estoque');
