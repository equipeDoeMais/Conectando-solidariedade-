<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=campanhas');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$cdMeta = (int)($_POST['cd_meta'] ?? 0);

// garante que a meta pertence a uma campanha da ONG logada
$stmt = $pdo->prepare(
    'SELECT m.* FROM tb_meta_campanha m
     JOIN tb_campanha c ON c.cd_campanha = m.cd_campanha
     WHERE m.cd_meta = ? AND c.tb_perfil_ong_cd_ong = ?'
);
$stmt->execute([$cdMeta, $ong['cd_ong']]);
$meta = $stmt->fetch();

if (!$meta) {
    flash('Meta não encontrada.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

try {
    if ($meta['tipo_meta'] === 'dinheiro') {
        $valorAtual = (float)str_replace(',', '.', $_POST['valor_atual'] ?? 0);
        if ($valorAtual < 0) $valorAtual = 0;
        $stmt = $pdo->prepare('UPDATE tb_meta_campanha SET valor_atual = ? WHERE cd_meta = ?');
        $stmt->execute([$valorAtual, $cdMeta]);
    } else {
        $quantidadeAtual = (int)($_POST['quantidade_atual'] ?? 0);
        if ($quantidadeAtual < 0) $quantidadeAtual = 0;
        $stmt = $pdo->prepare('UPDATE tb_meta_campanha SET quantidade_atual = ? WHERE cd_meta = ?');
        $stmt->execute([$quantidadeAtual, $cdMeta]);
    }

    sincronizar_meta_financeira_campanha($pdo, $meta['cd_campanha']);
    flash('Progresso da meta atualizado!', 'success');
} catch (Exception $e) {
    flash('Não foi possível atualizar o progresso.', 'danger');
}

redirecionar('../painel_ong.php?secao=campanhas&campanha=' . $meta['cd_campanha']);
