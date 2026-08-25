<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php');
validar_csrf();

$usuario = usuario_atual();
$ong = ong_do_usuario_logado($pdo);

$nomeOng = trim($_POST['nm_ong'] ?? '');
$categoria = trim($_POST['categoria_atuacao'] ?? '');
$telefone = preg_replace('/\D/', '', $_POST['nr_telefone'] ?? '');
$cep = preg_replace('/\D/', '', $_POST['cep_endereco'] ?? '');
$numero = (int)($_POST['nr_endereco'] ?? 0);
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

$whatsapp   = preg_replace('/\D/', '', $_POST['whatsapp'] ?? '');
$emailContato = trim($_POST['email_contato'] ?? '');
$instagram  = trim(ltrim($_POST['instagram'] ?? '', '@'));
$facebook   = trim($_POST['facebook'] ?? '');
$site       = trim($_POST['site'] ?? '');
$cidade     = trim($_POST['cidade'] ?? '');
$sobreOng   = trim($_POST['sobre_ong'] ?? '');
$aceitaDinheiro   = isset($_POST['aceita_dinheiro']) ? 1 : 0;
$aceitaAlimentos  = isset($_POST['aceita_alimentos']) ? 1 : 0;
$aceitaRoupas     = isset($_POST['aceita_roupas']) ? 1 : 0;
$aceitaMateriais  = isset($_POST['aceita_materiais']) ? 1 : 0;
$aceitaVoluntario = isset($_POST['aceita_voluntario']) ? 1 : 0;

if ($nomeOng === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('Preencha os dados corretamente.', 'danger');
    redirecionar('../painel_ong.php?secao=perfil');
}

if ($emailContato !== '' && !filter_var($emailContato, FILTER_VALIDATE_EMAIL)) {
    flash('Informe um e-mail público válido.', 'danger');
    redirecionar('../painel_ong.php?secao=perfil');
}

if ($site !== '' && !preg_match('#^https?://#i', $site)) {
    $site = 'https://' . $site;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'UPDATE tb_perfil_ong SET nm_ong=?, categoria_atuacao=?, nr_telefone=?, cep_endereco=?, nr_endereco=?,
            whatsapp=?, email_contato=?, instagram=?, facebook=?, site=?, cidade=?, sobre_ong=?,
            aceita_dinheiro=?, aceita_alimentos=?, aceita_roupas=?, aceita_materiais=?, aceita_voluntario=?
         WHERE cd_ong=?'
    );
    $stmt->execute([
        $nomeOng, $categoria, $telefone, $cep, $numero,
        $whatsapp ?: null, $emailContato ?: null, $instagram ?: null, $facebook ?: null, $site ?: null, $cidade ?: null, $sobreOng ?: null,
        $aceitaDinheiro, $aceitaAlimentos, $aceitaRoupas, $aceitaMateriais, $aceitaVoluntario,
        $ong['cd_ong'],
    ]);

    if ($senha !== '') {
        if (strlen($senha) < 6) throw new Exception('A nova senha deve ter no mínimo 6 caracteres.');
        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE tb_usuario SET nm_usuario=?, email=?, telefone=?, senha=? WHERE cd_usuario=?');
        $stmt->execute([$nomeOng, $email, $telefone, $hash, $usuario['cd_usuario']]);
    } else {
        $stmt = $pdo->prepare('UPDATE tb_usuario SET nm_usuario=?, email=?, telefone=? WHERE cd_usuario=?');
        $stmt->execute([$nomeOng, $email, $telefone, $usuario['cd_usuario']]);
    }

    $pdo->commit();

    $_SESSION['usuario']['nm_usuario'] = $nomeOng;
    $_SESSION['usuario']['email'] = $email;
    $_SESSION['usuario']['telefone'] = $telefone;

    flash('Perfil da ONG atualizado com sucesso!', 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível concluir esta ação. Tente novamente.', 'danger');
} catch (Exception $e) {
    $pdo->rollBack();
    flash('Erro ao atualizar perfil: ' . $e->getMessage(), 'danger');
}

redirecionar('../painel_ong.php?secao=perfil');
