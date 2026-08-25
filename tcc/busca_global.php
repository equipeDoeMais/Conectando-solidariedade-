<?php
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) {
    echo json_encode(['campanhas' => [], 'ongs' => []]);
    exit;
}

$like = '%' . $q . '%';

// Só busca entre dados já públicos: campanhas ativas de ONGs aprovadas,
// e ONGs aprovadas. Nada de dados administrativos, e-mails de login,
// documentos ou informações sensíveis passa por aqui.
$stmt = $pdo->prepare(
    "SELECT c.cd_campanha, c.titulo, o.nm_ong
     FROM tb_campanha c
     JOIN tb_perfil_ong o ON o.cd_ong = c.tb_perfil_ong_cd_ong
     WHERE c.status = 'ativa' AND o.st_validacao = 'aprovado'
       AND (c.titulo LIKE ? OR c.descricao LIKE ? OR o.nm_ong LIKE ? OR o.categoria_atuacao LIKE ?)
     ORDER BY c.dt_criacao DESC
     LIMIT 6"
);
$stmt->execute([$like, $like, $like, $like]);
$campanhas = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT cd_ong, nm_ong, categoria_atuacao, foto_perfil
     FROM tb_perfil_ong
     WHERE st_validacao = 'aprovado'
       AND (nm_ong LIKE ? OR categoria_atuacao LIKE ? OR cidade LIKE ? OR sobre_ong LIKE ?)
     ORDER BY nm_ong
     LIMIT 6"
);
$stmt->execute([$like, $like, $like, $like]);
$ongs = $stmt->fetchAll();

echo json_encode(['campanhas' => $campanhas, 'ongs' => $ongs]);
