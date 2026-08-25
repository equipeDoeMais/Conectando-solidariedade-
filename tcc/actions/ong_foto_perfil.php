<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php?secao=perfil');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$acao = $_POST['acao'] ?? 'enviar';
$pastaDestino = __DIR__ . '/../uploads/ong_perfil';

if ($acao === 'remover') {
    remover_arquivo_imagem($pastaDestino, $ong['foto_perfil']);
    $stmt = $pdo->prepare('UPDATE tb_perfil_ong SET foto_perfil = NULL WHERE cd_ong = ?');
    $stmt->execute([$ong['cd_ong']]);
    flash('Foto de perfil removida.', 'success');
    redirecionar('../painel_ong.php?secao=perfil');
}

$erro = null;
$nomeArquivo = salvar_upload_imagem($_FILES['foto'] ?? [], $pastaDestino, 'ong' . $ong['cd_ong'], $erro, 5);

if (!$nomeArquivo) {
    flash($erro ?? 'Não foi possível enviar a imagem.', 'danger');
    redirecionar('../painel_ong.php?secao=perfil');
}

try {
    $fotoAntiga = $ong['foto_perfil'];
    $stmt = $pdo->prepare('UPDATE tb_perfil_ong SET foto_perfil = ? WHERE cd_ong = ?');
    $stmt->execute([$nomeArquivo, $ong['cd_ong']]);
    remover_arquivo_imagem($pastaDestino, $fotoAntiga); // substitui: remove a antiga só depois do sucesso
    flash('Foto de perfil atualizada!', 'success');
} catch (PDOException $e) {
    remover_arquivo_imagem($pastaDestino, $nomeArquivo);
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível salvar a foto. Tente novamente.', 'danger');
}

redirecionar('../painel_ong.php?secao=perfil');
