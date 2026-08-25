<?php
require_once __DIR__ . '/includes/functions.php';
exigir_login();

$id = (int)($_GET['id'] ?? 0);
$usuarioAtual = usuario_atual();

$stmt = $pdo->prepare("SELECT * FROM tb_usuario WHERE cd_usuario = ? AND tipo_usuario = 'doador'");
$stmt->execute([$id]);
$doador = $stmt->fetch();

if (!$doador) {
    flash('Doador não encontrado.', 'danger');
    redirecionar('index.php');
}

// Controle de acesso: o próprio doador, um administrador, ou uma ONG que
// já recebeu uma manifestação de interesse desse doador podem ver o perfil.
$podeVer = false;
if ((int)$usuarioAtual['cd_usuario'] === (int)$doador['cd_usuario']) {
    $podeVer = true;
} elseif ($usuarioAtual['tipo_usuario'] === 'admin') {
    $podeVer = true;
} elseif ($usuarioAtual['tipo_usuario'] === 'ong') {
    $ongLogada = ong_do_usuario_logado($pdo);
    $stmt = $pdo->prepare('SELECT 1 FROM tb_interesse WHERE fk_usuario_doador = ? AND fk_cd_ong = ? LIMIT 1');
    $stmt->execute([$doador['cd_usuario'], $ongLogada['cd_ong']]);
    $podeVer = (bool)$stmt->fetch();
}

if (!$podeVer) {
    flash('Você só pode ver o perfil de doadores que já manifestaram interesse em ajudar sua ONG.', 'danger');
    redirecionar('painel_ong.php?secao=interessados');
}

$contatos = contatos_do_doador($pdo, $doador['cd_usuario']);

$tituloPagina = $doador['nm_usuario'];
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-page" style="max-width:640px;">

    <div class="ong-perfil-header">
        <img src="<?= !empty($doador['caminho_foto_perfil']) ? h('uploads/doador_perfil/' . $doador['caminho_foto_perfil']) : 'assets/img/doador-padrao.svg' ?>" alt="Foto de <?= h($doador['nm_usuario']) ?>" class="ong-perfil-foto">
        <div>
            <span class="categoria-pill mb-2" style="display:inline-block;">Doador(a)</span>
            <h2 class="fw-bold" style="color:var(--purple-dark);margin:4px 0;"><?= h($doador['nm_usuario']) ?></h2>
        </div>
    </div>

    <?php if (!empty($doador['bio_doador'])): ?>
        <div class="card mb-4">
            <h4 class="fw-bold mb-2" style="font-size:1rem;color:var(--purple-dark);">Sobre</h4>
            <p style="white-space:pre-line;"><?= h($doador['bio_doador']) ?></p>
        </div>
    <?php endif; ?>

    <h3 class="section-title">Contato</h3>
    <div class="card doador-contatos-grid mb-4">
        <?php if ($doador['telefone']): ?>
            <a class="btn btn-outline btn-sm" target="_blank" href="<?= h(link_whatsapp($doador['telefone'], 'Olá ' . $doador['nm_usuario'] . '! Vi que você quer ajudar pelo Conectando Solidariedade.')) ?>">WhatsApp</a>
        <?php endif; ?>
        <?php if ($doador['email']): ?>
            <a class="btn btn-outline btn-sm" href="mailto:<?= h($doador['email']) ?>">E-mail principal</a>
        <?php endif; ?>
        <?php foreach ($contatos as $tipo => $valor): ?>
            <?php $link = link_contato_doador($tipo, $valor); ?>
            <?php if ($link): ?>
                <a class="btn btn-outline btn-sm" target="_blank" href="<?= h($link) ?>"><?= h(rotulo_tipo_contato($tipo)) ?></a>
            <?php else: ?>
                <span class="btn btn-outline btn-sm" style="cursor:default;"><?= h(rotulo_tipo_contato($tipo)) ?>: <?= h($valor) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (empty($contatos) && !$doador['telefone']): ?>
            <p class="text-muted small mb-0">Este doador não cadastrou contatos adicionais.</p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
