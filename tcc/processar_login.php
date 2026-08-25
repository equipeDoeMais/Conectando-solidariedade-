<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('login.php');
validar_csrf();

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM tb_usuario WHERE email = ?');
$stmt->execute([$email]);
$usuario = $stmt->fetch();

if (!$usuario || !password_verify($senha, $usuario['senha'])) {
    flash('E-mail ou senha inválidos.', 'danger');
    redirecionar('login.php');
}

if ($usuario['status_conta'] !== 'ativo') {
    flash('Sua conta está ' . $usuario['status_conta'] . '. Entre em contato com o suporte.', 'danger');
    redirecionar('login.php');
}

unset($usuario['senha']);
session_regenerate_id(true); // evita fixação de sessão ao trocar de nível de privilégio
$_SESSION['usuario'] = $usuario;

flash('Bem-vindo(a), ' . explode(' ', $usuario['nm_usuario'])[0] . '!', 'success');

$destino = 'painel_doador.php';
if ($usuario['tipo_usuario'] === 'ong') $destino = 'painel_ong.php';
if ($usuario['tipo_usuario'] === 'admin') $destino = 'painel_admin.php';
redirecionar($destino);
