<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=galeria');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$descricao = trim($_POST['descricao'] ?? '');
if (mb_strlen($descricao) > 255) {
    $descricao = mb_substr($descricao, 0, 255);
}

$pastaDestino = __DIR__ . '/../uploads/ong_galeria';
$erro = null;
$nomeArquivo = salvar_upload_imagem($_FILES['foto'] ?? [], $pastaDestino, 'galeria' . $ong['cd_ong'], $erro, 5);

if (!$nomeArquivo) {
    flash($erro ?? 'Não foi possível enviar a imagem.', 'danger');
    redirecionar('../painel_ong.php?secao=galeria');
}

try {
    $stmt = $pdo->prepare('INSERT INTO tb_galeria_ong (tb_perfil_ong_cd_ong, arquivo, descricao) VALUES (?, ?, ?)');
    $stmt->execute([$ong['cd_ong'], $nomeArquivo, $descricao !== '' ? $descricao : null]);
    flash('Foto adicionada à galeria!', 'success');
} catch (PDOException $e) {
    remover_arquivo_imagem($pastaDestino, $nomeArquivo);
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível salvar a foto. Tente novamente.', 'danger');
}

redirecionar('../painel_ong.php?secao=galeria');
