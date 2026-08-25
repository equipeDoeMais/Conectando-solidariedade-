<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=campanhas');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$cdCampanha = (int)($_POST['cd_campanha'] ?? 0);

// garante que a campanha pertence à ONG logada
$stmt = $pdo->prepare('SELECT * FROM tb_campanha WHERE cd_campanha = ? AND tb_perfil_ong_cd_ong = ?');
$stmt->execute([$cdCampanha, $ong['cd_ong']]);
$campanha = $stmt->fetch();

if (!$campanha) {
    flash('Campanha não encontrada.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas');
}

$nomeMeta = trim($_POST['nome_meta'] ?? '');
$tipoMeta = ($_POST['tipo_meta'] ?? '') === 'dinheiro' ? 'dinheiro' : 'quantidade';

if ($nomeMeta === '') {
    flash('Informe um nome para a meta.', 'danger');
    redirecionar('../painel_ong.php?secao=campanhas&campanha=' . $cdCampanha);
}
if (mb_strlen($nomeMeta) > 100) {
    $nomeMeta = mb_substr($nomeMeta, 0, 100);
}

try {
    if ($tipoMeta === 'dinheiro') {
        // só pode existir uma meta em dinheiro por campanha (é a mesma exibida nas listagens)
        $stmt = $pdo->prepare("SELECT cd_meta FROM tb_meta_campanha WHERE cd_campanha = ? AND tipo_meta = 'dinheiro'");
        $stmt->execute([$cdCampanha]);
        if ($stmt->fetch()) {
            throw new Exception('Esta campanha já possui uma meta em dinheiro. Edite a meta existente.');
        }
        $valorNecessario = (float)str_replace(',', '.', $_POST['valor_necessario'] ?? 0);
        if ($valorNecessario <= 0) {
            throw new Exception('Informe um valor de meta válido.');
        }
        $stmt = $pdo->prepare(
            "INSERT INTO tb_meta_campanha (cd_campanha, nome_meta, tipo_meta, valor_necessario, valor_atual)
             VALUES (?, ?, 'dinheiro', ?, 0)"
        );
        $stmt->execute([$cdCampanha, $nomeMeta, $valorNecessario]);
    } else {
        $unidadeMeta = trim($_POST['unidade_meta'] ?? '');
        if (mb_strlen($unidadeMeta) > 30) $unidadeMeta = mb_substr($unidadeMeta, 0, 30);
        $quantidadeNecessaria = (int)($_POST['quantidade_necessaria'] ?? 0);
        if ($quantidadeNecessaria <= 0) {
            throw new Exception('Informe uma quantidade necessária válida.');
        }
        $stmt = $pdo->prepare(
            "INSERT INTO tb_meta_campanha (cd_campanha, nome_meta, tipo_meta, unidade_meta, quantidade_necessaria, quantidade_atual)
             VALUES (?, ?, 'quantidade', ?, ?, 0)"
        );
        $stmt->execute([$cdCampanha, $nomeMeta, $unidadeMeta ?: null, $quantidadeNecessaria]);
    }

    sincronizar_meta_financeira_campanha($pdo, $cdCampanha);
    flash('Meta adicionada à campanha!', 'success');
} catch (Exception $e) {
    flash($e->getMessage() ?: 'Não foi possível adicionar a meta.', 'danger');
}

redirecionar('../painel_ong.php?secao=campanhas&campanha=' . $cdCampanha);
