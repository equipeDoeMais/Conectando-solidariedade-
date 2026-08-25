<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$cdAssistido = (int)($_POST['cd_assistido'] ?? 0);
$tipoDoc = in_array($_POST['tipo_documento'] ?? '', ['rg','cpf','comprovante_residencia','comprovante_renda','outro'], true)
    ? $_POST['tipo_documento'] : 'outro';

$stmt = $pdo->prepare('SELECT * FROM tb_assistido WHERE cd_assistido = ? AND tb_perfil_ong_cd_ong = ?');
$stmt->execute([$cdAssistido, $ong['cd_ong']]);
if (!$stmt->fetch()) {
    flash('Assistido inválido.', 'danger');
    redirecionar('../painel_ong.php?secao=documentos');
}

$nomeArquivo = null;

if (!empty($_FILES['arquivo']['name']) && ($_FILES['arquivo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
    $extensoesPermitidas = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    $ext = strtolower(pathinfo($_FILES['arquivo']['name'], PATHINFO_EXTENSION));

    if (!array_key_exists($ext, $extensoesPermitidas)) {
        flash('Formato de arquivo não permitido. Use PDF, JPG ou PNG.', 'danger');
        redirecionar('../painel_ong.php?secao=documentos');
    }
    if ($_FILES['arquivo']['size'] <= 0 || $_FILES['arquivo']['size'] > 5 * 1024 * 1024) {
        flash('O arquivo deve ter no máximo 5MB.', 'danger');
        redirecionar('../painel_ong.php?secao=documentos');
    }
    if (!is_uploaded_file($_FILES['arquivo']['tmp_name'])) {
        flash('Falha no envio do arquivo. Tente novamente.', 'danger');
        redirecionar('../painel_ong.php?secao=documentos');
    }

    // valida o conteúdo real do arquivo, não apenas a extensão informada pelo navegador
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $_FILES['arquivo']['tmp_name']);
    finfo_close($finfo);
    if ($mimeReal !== $extensoesPermitidas[$ext]) {
        flash('O conteúdo do arquivo não corresponde ao formato esperado.', 'danger');
        redirecionar('../painel_ong.php?secao=documentos');
    }

    $nomeArquivo = 'doc_' . $cdAssistido . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destino = __DIR__ . '/../uploads/documentos/' . $nomeArquivo;
    if (!move_uploaded_file($_FILES['arquivo']['tmp_name'], $destino)) {
        flash('Não foi possível salvar o arquivo. Tente novamente.', 'danger');
        redirecionar('../painel_ong.php?secao=documentos');
    }
} else {
    flash('Selecione um arquivo para enviar.', 'danger');
    redirecionar('../painel_ong.php?secao=documentos');
}

$stmt = $pdo->prepare(
    'INSERT INTO tb_documento (tipo_documento, arquivo, status, tb_assistido_cd_assistido) VALUES (?, ?, "pendente", ?)'
);
$stmt->execute([$tipoDoc, $nomeArquivo, $cdAssistido]);

flash('Documento enviado com sucesso!', 'success');
redirecionar('../painel_ong.php?secao=documentos');
