<?php
require_once __DIR__ . '/../includes/functions.php';
exigir_tipo('ong');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../painel_ong.php');
validar_csrf();

$ong = ong_do_usuario_logado($pdo);
$id = (int)($_POST['cd_assistido'] ?? 0);
$nome = trim($_POST['nm_usuario'] ?? '');
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
$numero = (int)($_POST['nr_residencia'] ?? 0) ?: null;
$cep = preg_replace('/\D/', '', $_POST['cep_residencia'] ?? '');
$cpf = preg_replace('/\D/', '', $_POST['cpf_usuario'] ?? '');
$referencia = trim($_POST['referencia'] ?? '');
$renda = (float)str_replace(',', '.', $_POST['rend_familiar'] ?? 0);
$moradores = (int)($_POST['qt_moradores'] ?? 0) ?: null;
$necessidade = trim($_POST['ds_necessidade'] ?? '');
$prioridade = in_array($_POST['id_prioridade'] ?? '', ['baixa','media','alta'], true) ? $_POST['id_prioridade'] : 'media';
$ativo = isset($_POST['st_assistido']) ? 1 : 0;

if ($nome === '') {
    flash('Informe o nome do assistido.', 'danger');
    redirecionar('../painel_ong.php?secao=assistidos');
}

if ($id > 0) {
    $stmt = $pdo->prepare(
        'UPDATE tb_assistido SET nm_usuario=?, telefone=?, nr_residencia=?, cep_residencia=?, cpf_usuario=?, referencia=?, rend_familiar=?, qt_moradores=?, ds_necessidade=?, id_prioridade=?, st_assistido=?
         WHERE cd_assistido=? AND tb_perfil_ong_cd_ong=?'
    );
    $stmt->execute([$nome, $telefone, $numero, $cep, $cpf, $referencia, $renda, $moradores, $necessidade, $prioridade, $ativo, $id, $ong['cd_ong']]);
    flash('Assistido atualizado!', 'success');
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO tb_assistido (nm_usuario, telefone, nr_residencia, cep_residencia, cpf_usuario, referencia, rend_familiar, qt_moradores, ds_necessidade, id_prioridade, tb_perfil_ong_cd_ong, st_assistido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $stmt->execute([$nome, $telefone, $numero, $cep, $cpf, $referencia, $renda, $moradores, $necessidade, $prioridade, $ong['cd_ong']]);
    flash('Assistido cadastrado!', 'success');
}

redirecionar('../painel_ong.php?secao=assistidos');
