<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('cadastro.php');
validar_csrf();

$tipo   = ($_POST['tipo'] ?? 'doador') === 'ong' ? 'ong' : 'doador';
$nome   = trim($_POST['nome'] ?? '');
$email  = trim($_POST['email'] ?? '');
$senha  = $_POST['senha'] ?? '';
$repetir = $_POST['repetir_senha'] ?? '';
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
$cep    = preg_replace('/\D/', '', $_POST['cep'] ?? '');
$numeroEndereco = (int)($_POST['numero_endereco'] ?? 0);

// --- validações básicas ---
if ($nome === '' || $email === '' || $senha === '' ) {
    flash('Preencha todos os campos obrigatórios.', 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
}
if (strlen($senha) < 6) {
    flash('A senha deve ter no mínimo 6 caracteres.', 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
}
if ($senha !== $repetir) {
    flash('As senhas não coincidem.', 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('Informe um e-mail válido.', 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
}

// e-mail duplicado?
$stmt = $pdo->prepare('SELECT cd_usuario FROM tb_usuario WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    flash('Este e-mail já está cadastrado.', 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
}

try {
    $pdo->beginTransaction();
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    if ($tipo === 'doador') {
        $cpf = preg_replace('/\D/', '', $_POST['cpf'] ?? '');

        $stmt = $pdo->prepare('SELECT cd_usuario FROM tb_usuario WHERE cpf_usuario = ?');
        $stmt->execute([$cpf]);
        if ($stmt->fetch()) {
            throw new Exception('Este CPF já está cadastrado.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO tb_usuario (nm_usuario, email, senha, tipo_usuario, telefone, nr_residencia, cep_residencia, cpf_usuario)
             VALUES (?, ?, ?, "doador", ?, ?, ?, ?)'
        );
        $stmt->execute([$nome, $email, $senhaHash, $telefone, $numeroEndereco, $cep, $cpf]);

    } else {
        $cnpj = trim($_POST['cnpj'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');

        $stmt = $pdo->prepare('SELECT cd_ong FROM tb_perfil_ong WHERE cnpj_ong = ?');
        $stmt->execute([$cnpj]);
        if ($stmt->fetch()) {
            throw new Exception('Este CNPJ já está cadastrado.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO tb_usuario (nm_usuario, email, senha, tipo_usuario, telefone, nr_residencia, cep_residencia)
             VALUES (?, ?, ?, "ong", ?, ?, ?)'
        );
        $stmt->execute([$nome, $email, $senhaHash, $telefone, $numeroEndereco, $cep]);
        $idUsuario = $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO tb_perfil_ong (nm_ong, nr_telefone, nr_endereco, cep_endereco, categoria_atuacao, cnpj_ong, st_validacao, tb_usuario_cd_usuario)
             VALUES (?, ?, ?, ?, ?, ?, "pendente", ?)'
        );
        $stmt->execute([$nome, $telefone, $numeroEndereco, $cep, $categoria, $cnpj, $idUsuario]);
    }

    $pdo->commit();
    flash('Cadastro realizado com sucesso! Faça login para continuar.', 'success');
    redirecionar('login.php');

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[Conectando Solidariedade] ' . $e->getMessage());
    flash('Não foi possível concluir o cadastro. Tente novamente.', 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
} catch (Exception $e) {
    $pdo->rollBack();
    flash('Erro ao cadastrar: ' . $e->getMessage(), 'danger');
    redirecionar('cadastro.php?tipo=' . $tipo);
}
