<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('doador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_doador.php?secao=meu_perfil');
validar_csrf();

$usuario = usuario_atual();
$acao = $_POST['acao'] ?? 'enviar';
$pastaDestino = __DIR__ . '/../uploads/doador_perfil';

if (!is_dir($pastaDestino)) {
    @mkdir($pastaDestino, 0775, true);
}

if ($acao === 'remover') {
    remover_arquivo_imagem($pastaDestino, $usuario['caminho_foto_perfil'] ?? null);
    $stmt = $pdo->prepare('UPDATE tb_usuario SET caminho_foto_perfil = NULL WHERE cd_usuario = ?');
    $stmt->execute([$usuario['cd_usuario']]);
    $_SESSION['usuario']['caminho_foto_perfil'] = null;
    flash('Foto de perfil removida.', 'success');
    redirecionar('../painel_doador.php?secao=meu_perfil');
}

$erro = null;
$nomeArquivo = salvar_upload_imagem($_FILES['foto'] ?? [], $pastaDestino, 'doador' . $usuario['cd_usuario'], $erro, 5);

if (!$nomeArquivo) {
    flash($erro ?? 'Não foi possível enviar a imagem.', 'danger');
    redirecionar('../painel_doador.php?secao=meu_perfil');
}

try {
    $fotoAntiga = $usuario['caminho_foto_perfil'] ?? null;
    $stmt = $pdo->prepare('UPDATE tb_usuario SET caminho_foto_perfil = ? WHERE cd_usuario = ?');
    $stmt->execute([$nomeArquivo, $usuario['cd_usuario']]);
    remover_arquivo_imagem($pastaDestino, $fotoAntiga);
    $_SESSION['usuario']['caminho_foto_perfil'] = $nomeArquivo;
    flash('Foto de perfil atualizada!', 'success');
} catch (PDOException $e) {
    remover_arquivo_imagem($pastaDestino, $nomeArquivo);
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível salvar a foto. Tente novamente.', 'danger');
}

redirecionar('../painel_doador.php?secao=meu_perfil');
