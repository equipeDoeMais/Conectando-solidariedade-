<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT c.*, o.nm_ong, o.categoria_atuacao, o.cd_ong,
            o.whatsapp, o.email_contato, o.instagram, o.facebook, o.site,
            o.nr_telefone, o.st_validacao
     FROM tb_campanha c
     JOIN tb_perfil_ong o ON o.cd_ong = c.tb_perfil_ong_cd_ong
     WHERE c.cd_campanha = ?"
);
$stmt->execute([$id]);
$campanha = $stmt->fetch();

if (!$campanha) {
    flash('Campanha não encontrada.', 'danger');
    redirecionar('campanhas.php');
}

if ($campanha['st_validacao'] !== 'aprovado') {
    $usuarioAtual = usuario_atual();
    $ehDonoOuAdmin = false;

    if ($usuarioAtual && $usuarioAtual['tipo_usuario'] === 'admin') {
        $ehDonoOuAdmin = true;
    } elseif ($usuarioAtual && $usuarioAtual['tipo_usuario'] === 'ong') {
        $donoStmt = $pdo->prepare('SELECT 1 FROM tb_perfil_ong WHERE cd_ong = ? AND tb_usuario_cd_usuario = ?');
        $donoStmt->execute([$campanha['cd_ong'], $usuarioAtual['cd_usuario']]);
        $ehDonoOuAdmin = (bool)$donoStmt->fetch();
    }

    if (!$ehDonoOuAdmin) {
        flash('Esta campanha não está disponível no momento.', 'danger');
        redirecionar('campanhas.php');
    }
}

$tituloPagina = $campanha['titulo'];
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-page" style="max-width:820px;">
    <span class="categoria-pill mb-2" style="display:inline-block;"><?= h($campanha['categoria_atuacao'] ?: 'Causa social') ?></span>
    <h2 class="fw-bold" style="color:var(--purple-dark);"><?= h($campanha['titulo']) ?></h2>
    <p class="small text-muted">Organizado por <a href="ong.php?id=<?= (int)$campanha['cd_ong'] ?>" style="color:var(--purple-main);font-weight:700;"><?= h($campanha['nm_ong']) ?></a></p>

    <?php $metasCampanha = metas_da_campanha($pdo, $campanha['cd_campanha']); ?>

    <?php if (!empty($metasCampanha)): ?>
        <h4 class="fw-bold mt-3 mb-2" style="font-size:1rem;color:var(--purple-dark);">O que esta campanha precisa</h4>
        <div class="metas-publico mb-4">
            <?php foreach ($metasCampanha as $m): ?>
                <div class="meta-item">
                    <div class="flex-between" style="align-items:center;">
                        <strong class="small"><?= h($m['nome_meta']) ?></strong>
                        <span class="small text-muted"><?= progresso_meta($m) ?>%</span>
                    </div>
                    <div class="progress-outer" style="height:10px;"><div class="progress-inner" style="width:<?= progresso_meta($m) ?>%"></div></div>
                    <div class="progress-meta small"><span><?= h(rotulo_progresso_meta($m)) ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="progress-outer mt-2"><div class="progress-inner" style="width:<?= progresso_campanha($campanha['arrecadado'], $campanha['meta']) ?>%"></div></div>
        <div class="progress-meta mb-3">
            <span><?= moeda($campanha['arrecadado']) ?> arrecadado de <?= moeda($campanha['meta']) ?></span>
            <span><?= progresso_campanha($campanha['arrecadado'], $campanha['meta']) ?>%</span>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <p style="white-space:pre-line;"><?= h($campanha['descricao']) ?></p>
    </div>

    <div class="alert alert-info mb-4" style="max-width:600px;">
        O Conectando Solidariedade não recebe nem processa doações. Ao clicar em <strong>"Quero ajudar"</strong> você é conectado diretamente à ONG, e é ela quem orienta e recebe a sua contribuição.
    </div>

    <div class="card" style="max-width:460px;">
        <h3 class="fw-bold mb-2" style="color:var(--purple-dark);font-size:1.1rem;">Quero ajudar esta campanha</h3>

        <?php if ($campanha['status'] !== 'ativa'): ?>
            <p class="text-muted">Esta campanha não está mais recebendo interessados.</p>
        <?php elseif (!usuario_logado()): ?>
            <p class="text-muted small mb-2">Entre com sua conta de doador para se conectar com a ONG.</p>
            <a href="login.php" class="btn btn-purple btn-block">ENTRAR PARA AJUDAR</a>
        <?php elseif (usuario_atual()['tipo_usuario'] !== 'doador'): ?>
            <p class="text-muted small">Apenas contas de doador podem manifestar interesse em ajudar.</p>
        <?php else:
            $doador = usuario_atual();
            $temCanal = $campanha['whatsapp'] || $campanha['nr_telefone'] || $campanha['email_contato'] || $campanha['instagram'] || $campanha['facebook'] || $campanha['site'];
        ?>
            <p class="small text-muted mb-3">Escolha como quer ajudar e como prefere ser contatado. A ONG <strong><?= h($campanha['nm_ong']) ?></strong> vai receber seu nome e seus contatos para poder falar com você.</p>

            <form action="interesse_registrar.php" method="POST">
                <?php campo_csrf(); ?>
                <input type="hidden" name="cd_campanha" value="<?= (int)$campanha['cd_campanha'] ?>">
                <input type="hidden" name="cd_ong" value="<?= (int)$campanha['cd_ong'] ?>">

                <label class="field-label">COMO VOCÊ QUER AJUDAR?</label>
                <select name="tipo_ajuda" class="field">
                    <option value="dinheiro">Doação financeira</option>
                    <option value="alimentos">Doação de alimentos</option>
                    <option value="roupas">Doação de roupas</option>
                    <option value="materiais">Materiais diversos</option>
                    <option value="voluntariado">Voluntariado</option>
                    <option value="outros">Outra forma</option>
                </select>

                <label class="field-label">MENSAGEM PARA A ONG (OPCIONAL)</label>
                <textarea name="mensagem" class="field" placeholder="Ex: Posso doar 5 cestas básicas ainda esta semana." maxlength="500"></textarea>

                <?php if ($temCanal): ?>
                    <label class="field-label">PREFERE SER CONTATADO POR</label>
                    <select name="canal_escolhido" class="field">
                        <?php if ($campanha['whatsapp']): ?><option value="whatsapp">WhatsApp</option><?php endif; ?>
                        <?php if ($campanha['nr_telefone']): ?><option value="telefone">Telefone</option><?php endif; ?>
                        <?php if ($campanha['email_contato']): ?><option value="email">E-mail</option><?php endif; ?>
                        <?php if ($campanha['instagram']): ?><option value="instagram">Instagram</option><?php endif; ?>
                        <?php if ($campanha['facebook']): ?><option value="facebook">Facebook</option><?php endif; ?>
                        <?php if ($campanha['site']): ?><option value="site">Site</option><?php endif; ?>
                    </select>
                <?php endif; ?>

                <div class="alert alert-warning" style="font-size:.8rem;padding:.6rem .8rem;">
                    Seus dados de contato serão enviados à ONG:<br>
                    <strong><?= h($doador['nm_usuario']) ?></strong><br>
                    <?= h($doador['email']) ?><?= $doador['telefone'] ? ' · ' . h($doador['telefone']) : '' ?>
                </div>

                <button type="submit" class="btn btn-purple btn-block">QUERO AJUDAR</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (usuario_logado() && usuario_atual()['tipo_usuario'] === 'doador' && $campanha['status'] === 'ativa'): ?>
    <div class="card mt-3" style="max-width:460px;">
        <h4 class="fw-bold mb-2" style="font-size:.95rem;color:var(--purple-dark);">Ou fale diretamente com a ONG agora</h4>
        <div class="flex flex-col gap-1">
            <?php if ($campanha['whatsapp']): $msg = 'Olá! Encontrei a campanha "' . $campanha['titulo'] . '" no Conectando Solidariedade e gostaria de saber como posso ajudar.'; ?>
                <a class="btn btn-outline btn-sm" target="_blank" href="<?= h(link_whatsapp($campanha['whatsapp'], $msg)) ?>">WhatsApp da ONG</a>
            <?php endif; ?>
            <?php if ($campanha['instagram']): ?>
                <a class="btn btn-outline btn-sm" target="_blank" href="https://instagram.com/<?= h(ltrim($campanha['instagram'], '@')) ?>">Instagram da ONG</a>
            <?php endif; ?>
            <?php if ($campanha['email_contato']): ?>
                <a class="btn btn-outline btn-sm" href="mailto:<?= h($campanha['email_contato']) ?>">E-mail da ONG</a>
            <?php endif; ?>
            <?php if ($campanha['nr_telefone']): ?>
                <a class="btn btn-outline btn-sm" href="tel:+55<?= h($campanha['nr_telefone']) ?>">Telefone: <?= h($campanha['nr_telefone']) ?></a>
            <?php endif; ?>
            <?php if ($campanha['site']): ?>
                <a class="btn btn-outline btn-sm" target="_blank" href="<?= h($campanha['site']) ?>">Site oficial</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
