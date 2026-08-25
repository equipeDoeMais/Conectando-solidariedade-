<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('doador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_doador.php?secao=meu_perfil');
validar_csrf();

$usuario = usuario_atual();

$bio = trim($_POST['bio_doador'] ?? '');
if (mb_strlen($bio) > 280) {
    $bio = mb_substr($bio, 0, 280);
}

// tipo => [valor bruto do form, se precisa normalizar como telefone]
$camposContato = [
    'whatsapp' => $_POST['whatsapp'] ?? '',
    'instagram' => $_POST['instagram'] ?? '',
    'facebook' => $_POST['facebook'] ?? '',
    'email' => $_POST['email_contato'] ?? '',
    'telegram' => $_POST['telegram'] ?? '',
    'site' => $_POST['site'] ?? '',
    'linkedin' => $_POST['linkedin'] ?? '',
    'outro' => $_POST['outro_contato'] ?? '',
];

$erros = [];
$valores = [];

foreach ($camposContato as $tipo => $valor) {
    $valor = trim($valor);
    if ($valor === '') { $valores[$tipo] = null; continue; }

    if (mb_strlen($valor) > 150) $valor = mb_substr($valor, 0, 150);

    switch ($tipo) {
        case 'whatsapp':
            $valor = preg_replace('/\D/', '', $valor);
            if ($valor !== '' && (strlen($valor) < 10 || strlen($valor) > 13)) {
                $erros[] = 'Informe um número de WhatsApp válido, com DDD.';
                $valor = null;
            }
            break;
        case 'email':
            if (!filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                $erros[] = 'Informe um e-mail de contato válido.';
                $valor = null;
            }
            break;
        case 'instagram':
        case 'telegram':
            $valor = ltrim($valor, '@');
            break;
        case 'facebook':
        case 'site':
        case 'linkedin':
            if (!preg_match('#^https?://#i', $valor)) {
                $valor = 'https://' . $valor;
            }
            break;
    }
    $valores[$tipo] = $valor;
}

if (!empty($erros)) {
    flash(implode(' ', array_unique($erros)), 'danger');
    redirecionar('../painel_doador.php?secao=meu_perfil');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('UPDATE tb_usuario SET bio_doador = ? WHERE cd_usuario = ?');
    $stmt->execute([$bio !== '' ? $bio : null, $usuario['cd_usuario']]);

    foreach ($valores as $tipo => $valor) {
        if ($valor === null) {
            $stmt = $pdo->prepare('DELETE FROM tb_contato_doador WHERE cd_usuario = ? AND tipo_contato = ?');
            $stmt->execute([$usuario['cd_usuario'], $tipo]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO tb_contato_doador (cd_usuario, tipo_contato, valor_contato)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE valor_contato = VALUES(valor_contato)'
            );
            $stmt->execute([$usuario['cd_usuario'], $tipo, $valor]);
        }
    }

    $pdo->commit();
    $_SESSION['usuario']['bio_doador'] = $bio !== '' ? $bio : null;
    flash('Contatos atualizados com sucesso!', 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível salvar os contatos. Tente novamente.', 'danger');
}

redirecionar('../painel_doador.php?secao=meu_perfil');
