<?php
require_once __DIR__ . '/includes/functions.php';
exigir_tipo('doador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('campanhas.php');
validar_csrf();

$cdCampanha = (int)($_POST['cd_campanha'] ?? 0);
$cdOng      = (int)($_POST['cd_ong'] ?? 0);
$usuario    = usuario_atual();

$tiposValidos = ['dinheiro', 'alimentos', 'roupas', 'materiais', 'voluntariado', 'outros'];
$tipoAjuda = in_array($_POST['tipo_ajuda'] ?? '', $tiposValidos, true) ? $_POST['tipo_ajuda'] : 'outros';

$canaisValidos = ['whatsapp', 'instagram', 'facebook', 'email', 'telefone', 'site'];
$canalEscolhido = in_array($_POST['canal_escolhido'] ?? '', $canaisValidos, true) ? $_POST['canal_escolhido'] : null;

$mensagem = trim($_POST['mensagem'] ?? '');
if (mb_strlen($mensagem) > 500) {
    $mensagem = mb_substr($mensagem, 0, 500);
}

// valida se a campanha e a ong existem e batem
$stmt = $pdo->prepare("SELECT * FROM tb_campanha WHERE cd_campanha = ? AND tb_perfil_ong_cd_ong = ? AND status = 'ativa'");
$stmt->execute([$cdCampanha, $cdOng]);
$campanha = $stmt->fetch();

if (!$campanha) {
    flash('Campanha inválida ou não está mais ativa.', 'danger');
    redirecionar('campanhas.php');
}

try {
    // busca os dados atuais do doador (nome/e-mail/telefone) para enviar como contato à ONG
    $stmt = $pdo->prepare('SELECT nm_usuario, email, telefone FROM tb_usuario WHERE cd_usuario = ?');
    $stmt->execute([$usuario['cd_usuario']]);
    $doador = $stmt->fetch();

    if (!$doador || empty($doador['email'])) {
        throw new Exception('Não foi possível localizar seus dados de contato.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO tb_interesse
            (fk_usuario_doador, fk_cd_ong, cd_campanha, tipo_ajuda, mensagem, canal_escolhido, nome_doador, telefone_doador, email_doador, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "novo")'
    );
    $stmt->execute([
        $usuario['cd_usuario'],
        $cdOng,
        $cdCampanha,
        $tipoAjuda,
        $mensagem !== '' ? $mensagem : null,
        $canalEscolhido,
        $doador['nm_usuario'],
        $doador['telefone'],
        $doador['email'],
    ]);

    flash('Prontinho! A ONG recebeu seu contato e vai falar com você em breve. ❤', 'success');
} catch (Exception $e) {
    flash('Não foi possível registrar seu interesse. Tente novamente.', 'danger');
}

redirecionar('campanha.php?id=' . $cdCampanha);
