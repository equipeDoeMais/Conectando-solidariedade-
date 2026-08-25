<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);

if ($ong['st_validacao'] !== 'aprovado') {
    flash('Sua ONG precisa estar aprovada pelo administrador para criar campanhas.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

$titulo = trim($_POST['titulo'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$meta = (float)str_replace(',', '.', $_POST['meta'] ?? 0);

if ($titulo === '' || $meta <= 0) {
    flash('Preencha o título e uma meta válida.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO tb_campanha (titulo, descricao, meta, arrecadado, status, tb_perfil_ong_cd_ong)
         VALUES (?, ?, ?, 0, "ativa", ?)'
    );
    $stmt->execute([$titulo, $descricao, $meta, $ong['cd_ong']]);
    $cdCampanha = $pdo->lastInsertId();

    // já cria a meta financeira correspondente, para o novo sistema de metas múltiplas
    $stmt = $pdo->prepare(
        "INSERT INTO tb_meta_campanha (cd_campanha, nome_meta, tipo_meta, valor_necessario, valor_atual)
         VALUES (?, 'Dinheiro', 'dinheiro', ?, 0)"
    );
    $stmt->execute([$cdCampanha, $meta]);

    $pdo->commit();
    flash('Campanha criada com sucesso! Você já pode adicionar outras metas (itens, alimentos, roupas...) a ela.', 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível criar a campanha. Tente novamente.', 'danger');
}

redirecionar('../painel_ong.php?secao=campanhas');
