<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$cdItem = (int)($_POST['cd_item'] ?? 0);
$cdAssistido = (int)($_POST['cd_assistido'] ?? 0);
$observacao = trim($_POST['observacao'] ?? '');
$quantidadeEntregue = max(1, (int)($_POST['quantidade_entregue'] ?? 1));

// confirma que item e assistido pertencem à ONG logada
$stmt = $pdo->prepare('SELECT * FROM tb_estoque WHERE cd_item = ? AND tb_perfil_ong_cd_ong = ?');
$stmt->execute([$cdItem, $ong['cd_ong']]);
$item = $stmt->fetch();

$stmt = $pdo->prepare('SELECT * FROM tb_assistido WHERE cd_assistido = ? AND tb_perfil_ong_cd_ong = ?');
$stmt->execute([$cdAssistido, $ong['cd_ong']]);
$assistido = $stmt->fetch();

if (!$item || !$assistido) {
    flash('Item ou assistido inválido.', 'danger');
    redirecionar('../painel_ong.php?secao=entregas');
}
if ($item['quantidade'] < $quantidadeEntregue) {
    flash('Quantidade em estoque insuficiente para esta entrega.', 'danger');
    redirecionar('../painel_ong.php?secao=entregas');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('INSERT INTO tb_entrega (observacao, tb_estoque_cd_item, tb_assistido_cd_assistido) VALUES (?, ?, ?)');
    $stmt->execute([$observacao, $cdItem, $cdAssistido]);

    $stmt = $pdo->prepare('UPDATE tb_estoque SET quantidade = quantidade - ? WHERE cd_item = ?');
    $stmt->execute([$quantidadeEntregue, $cdItem]);

    $pdo->commit();
    flash('Entrega registrada com sucesso!', 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível concluir esta ação. Tente novamente.', 'danger');
} catch (Exception $e) {
    $pdo->rollBack();
    flash('Erro ao registrar entrega: ' . $e->getMessage(), 'danger');
}

redirecionar('../painel_ong.php?secao=entregas');
