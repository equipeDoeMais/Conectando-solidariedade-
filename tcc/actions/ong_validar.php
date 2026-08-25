<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_admin.php?secao=ongs');
validar_csrf();

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!in_array($status, ['aprovado', 'reprovado', 'pendente'], true)) {
    flash('Status inválido.', 'danger');
    redirecionar('../painel_admin.php?secao=ongs');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('UPDATE tb_perfil_ong SET st_validacao = ? WHERE cd_ong = ?');
    $stmt->execute([$status, $id]);

    $mensagem = 'Situação da ONG atualizada!';

    if ($status === 'reprovado') {
        // Suspende automaticamente todas as campanhas ativas desta ONG.
        // Usamos "suspensa" (e não "cancelada") para deixar claro que foi
        // uma ação administrativa, e não uma decisão da própria ONG.
        $stmt = $pdo->prepare("UPDATE tb_campanha SET status = 'suspensa' WHERE tb_perfil_ong_cd_ong = ? AND status = 'ativa'");
        $stmt->execute([$id]);
        $qtd = $stmt->rowCount();
        $mensagem = 'ONG reprovada.' . ($qtd > 0 ? " {$qtd} campanha(s) ativa(s) foram suspensas automaticamente." : '');
    }
    // Observação: ao APROVAR novamente, as campanhas "suspensa" NÃO voltam
    // a ficar ativas automaticamente. A própria ONG (ou o admin) decide
    // reativar cada campanha manualmente pelo painel da ONG, por segurança.

    $pdo->commit();
    flash($mensagem, $status === 'reprovado' ? 'warning' : 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível atualizar a situação da ONG. Tente novamente.', 'danger');
}

redirecionar('../painel_admin.php?secao=ongs');
