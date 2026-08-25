<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('doador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_doador.php');
validar_csrf();

$usuario = usuario_atual();
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
$cep = preg_replace('/\D/', '', $_POST['cep'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('Preencha os dados corretamente.', 'danger');
    redirecionar('../painel_doador.php?secao=meu_perfil');
}

try {
    if ($senha !== '') {
        if (strlen($senha) < 6) throw new Exception('A nova senha deve ter no mínimo 6 caracteres.');
        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE tb_usuario SET nm_usuario=?, email=?, telefone=?, cep_residencia=?, senha=? WHERE cd_usuario=?');
        $stmt->execute([$nome, $email, $telefone, $cep, $hash, $usuario['cd_usuario']]);
    } else {
        $stmt = $pdo->prepare('UPDATE tb_usuario SET nm_usuario=?, email=?, telefone=?, cep_residencia=? WHERE cd_usuario=?');
        $stmt->execute([$nome, $email, $telefone, $cep, $usuario['cd_usuario']]);
    }

    // atualiza sessão
    $_SESSION['usuario']['nm_usuario'] = $nome;
    $_SESSION['usuario']['email'] = $email;
    $_SESSION['usuario']['telefone'] = $telefone;
    $_SESSION['usuario']['cep_residencia'] = $cep;

    flash('Perfil atualizado com sucesso!', 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível concluir esta ação. Tente novamente.', 'danger');
} catch (Exception $e) {
    flash('Erro ao atualizar perfil: ' . $e->getMessage(), 'danger');
}
redirecionar('../painel_doador.php?secao=meu_perfil');
