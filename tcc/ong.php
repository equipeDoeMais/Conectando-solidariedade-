<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tb_perfil_ong WHERE cd_ong = ? AND st_validacao = 'aprovado'");
$stmt->execute([$id]);
$ong = $stmt->fetch();

if (!$ong) {
    flash('ONG não encontrada.', 'danger');
    redirecionar('ongs.php');
}

$stmt = $pdo->prepare("SELECT * FROM tb_campanha WHERE tb_perfil_ong_cd_ong = ? AND status = 'ativa' ORDER BY dt_criacao DESC");
$stmt->execute([$id]);
$campanhas = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) AS n FROM tb_assistido WHERE tb_perfil_ong_cd_ong = ? AND st_assistido = 1");
$stmt->execute([$id]);
$totalAssistidos = $stmt->fetch()['n'];

$stmt = $pdo->prepare("SELECT COUNT(*) AS n FROM tb_campanha WHERE tb_perfil_ong_cd_ong = ?");
$stmt->execute([$id]);
$totalCampanhasRealizadas = $stmt->fetch()['n'];

$stmt = $pdo->prepare("SELECT COUNT(*) AS n FROM tb_interesse WHERE fk_cd_ong = ?");
$stmt->execute([$id]);
$totalInteressados = $stmt->fetch()['n'];

$stmt = $pdo->prepare("SELECT * FROM tb_galeria_ong WHERE tb_perfil_ong_cd_ong = ? ORDER BY ordem ASC, dt_upload DESC");
$stmt->execute([$id]);
$galeria = $stmt->fetchAll();

$formasAjuda = [
    'aceita_dinheiro'   => ['Doação financeira', '💰'],
    'aceita_alimentos'  => ['Doação de alimentos', '🥫'],
    'aceita_roupas'     => ['Doação de roupas', '👕'],
    'aceita_materiais'  => ['Materiais diversos', '📦'],
    'aceita_voluntario' => ['Voluntariado', '🤝'],
];

$tituloPagina = $ong['nm_ong'];
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-page">

    <div class="ong-perfil-header">
        <img src="<?= $ong['foto_perfil'] ? h('uploads/ong_perfil/' . $ong['foto_perfil']) : 'assets/img/ong-padrao.svg' ?>" alt="Foto de <?= h($ong['nm_ong']) ?>" class="ong-perfil-foto">
        <div>
            <span class="categoria-pill mb-2" style="display:inline-block;"><?= h($ong['categoria_atuacao'] ?: 'Causa social') ?> · ONG verificada ✓</span>
            <h2 class="fw-bold" style="color:var(--purple-dark);margin:4px 0;"><?= h($ong['nm_ong']) ?></h2>
            <p class="text-muted small"><?= $ong['cidade'] ? '📍 ' . h($ong['cidade']) : '' ?></p>
        </div>
    </div>

    <?php if (!empty($ong['sobre_ong'])): ?>
        <div class="card mb-4" style="max-width:760px;">
            <h4 class="fw-bold mb-2" style="font-size:1rem;color:var(--purple-dark);">Sobre a ONG</h4>
            <p style="white-space:pre-line;"><?= h($ong['sobre_ong']) ?></p>
        </div>
    <?php endif; ?>

    <h4 class="fw-bold mb-2" style="font-size:1rem;color:var(--purple-dark);">Nossos números</h4>
    <div class="grid grid-4 mb-4">
        <div class="card card-stat"><h5>Famílias assistidas</h5><h2><?= (int)$totalAssistidos ?></h2></div>
        <div class="card card-stat"><h5>Campanhas realizadas</h5><h2><?= (int)$totalCampanhasRealizadas ?></h2></div>
        <div class="card card-stat"><h5>Campanhas ativas</h5><h2><?= count($campanhas) ?></h2></div>
        <div class="card card-stat"><h5>Pessoas conectadas</h5><h2><?= (int)$totalInteressados ?></h2></div>
    </div>

    <h3 class="section-title">Nossas campanhas</h3>
    <div class="grid grid-3 mb-4">
        <?php if (empty($campanhas)): ?>
            <p class="empty-state">Esta ONG não possui campanhas ativas no momento.</p>
        <?php endif; ?>
        <?php foreach ($campanhas as $c): ?>
            <div class="card campanha-card">
                <h3><?= h($c['titulo']) ?></h3>
                <p><?= h(mb_strimwidth($c['descricao'], 0, 110, '...')) ?></p>
                <div class="progress-outer"><div class="progress-inner" style="width:<?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%"></div></div>
                <div class="progress-meta">
                    <span><?= moeda($c['arrecadado']) ?> de <?= moeda($c['meta']) ?></span>
                    <span><?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%</span>
                </div>
                <a href="campanha.php?id=<?= (int)$c['cd_campanha'] ?>" class="btn btn-purple btn-block">QUERO AJUDAR</a>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($galeria)): ?>
        <h3 class="section-title">Nossas ações</h3>
        <p class="text-muted small mb-3">Veja um pouco do nosso trabalho</p>
        <div class="galeria-grid mb-4">
            <?php foreach ($galeria as $foto): ?>
                <button type="button" class="galeria-item" onclick="abrirGaleriaModal('uploads/ong_galeria/<?= h($foto['arquivo']) ?>', '<?= h(addslashes($foto['descricao'] ?? '')) ?>')">
                    <img src="uploads/ong_galeria/<?= h($foto['arquivo']) ?>" alt="<?= h($foto['descricao'] ?: 'Ação da ' . $ong['nm_ong']) ?>" loading="lazy">
                </button>
            <?php endforeach; ?>
        </div>

        <div id="galeriaModal" class="galeria-modal" onclick="fecharGaleriaModal(event)">
            <span class="galeria-modal-fechar" onclick="fecharGaleriaModal(event)">&times;</span>
            <img id="galeriaModalImg" src="" alt="">
            <p id="galeriaModalDesc" class="galeria-modal-desc"></p>
        </div>
    <?php endif; ?>

    <?php
    $formasAtivas = array_filter($formasAjuda, fn($chave) => !empty($ong[$chave]), ARRAY_FILTER_USE_KEY);
    ?>
    <?php if (!empty($formasAtivas)): ?>
        <h3 class="section-title">Como ajudar</h3>
        <div class="grid grid-3 mb-4">
            <?php foreach ($formasAtivas as $rotulo): ?>
                <div class="card" style="text-align:center;">
                    <div style="font-size:1.8rem;"><?= $rotulo[1] ?></div>
                    <p class="fw-bold mb-0"><?= h($rotulo[0]) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php $temContato = $ong['whatsapp'] || $ong['nr_telefone'] || $ong['email_contato'] || $ong['instagram'] || $ong['facebook'] || $ong['site']; ?>
    <?php if ($temContato): ?>
        <h3 class="section-title">Contato</h3>
        <div class="card mb-4" style="max-width:760px;">
            <div class="flex flex-wrap gap-1">
                <?php if ($ong['whatsapp']): ?><a class="btn btn-outline btn-sm" target="_blank" href="<?= h(link_whatsapp($ong['whatsapp'], 'Olá! Encontrei a ' . $ong['nm_ong'] . ' no Conectando Solidariedade e gostaria de saber como posso ajudar.')) ?>">WhatsApp</a><?php endif; ?>
                <?php if ($ong['instagram']): ?><a class="btn btn-outline btn-sm" target="_blank" href="https://instagram.com/<?= h(ltrim($ong['instagram'], '@')) ?>">Instagram</a><?php endif; ?>
                <?php if ($ong['facebook']): ?><a class="btn btn-outline btn-sm" target="_blank" href="<?= h($ong['facebook']) ?>">Facebook</a><?php endif; ?>
                <?php if ($ong['email_contato']): ?><a class="btn btn-outline btn-sm" href="mailto:<?= h($ong['email_contato']) ?>">E-mail</a><?php endif; ?>
                <?php if ($ong['nr_telefone']): ?><a class="btn btn-outline btn-sm" href="tel:+55<?= h($ong['nr_telefone']) ?>">Telefone</a><?php endif; ?>
                <?php if ($ong['site']): ?><a class="btn btn-outline btn-sm" target="_blank" href="<?= h($ong['site']) ?>">Site oficial</a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <h3 class="section-title" id="comentarios">Comentários</h3>
    <?php $comentarios = comentarios_da_ong($pdo, $id); ?>
    <div class="card mb-4" style="max-width:760px;">
        <?php if (usuario_logado() && usuario_atual()['tipo_usuario'] === 'doador'): ?>
            <?php $meuComentario = null; foreach ($comentarios as $cm) { if ((int)$cm['cd_usuario'] === (int)usuario_atual()['cd_usuario']) { $meuComentario = $cm; break; } } ?>
            <?php if (!$meuComentario): ?>
                <form action="actions/comentario_ong_salvar.php" method="POST" class="mb-3">
                    <?php campo_csrf(); ?>
                    <input type="hidden" name="cd_ong" value="<?= (int)$id ?>">
                    <label class="field-label">DEIXE UM COMENTÁRIO SOBRE ESTA ONG</label>
                    <textarea name="comentario" class="field" rows="3" maxlength="1000" placeholder="Conte sua experiência com esta ONG..." required></textarea>
                    <button type="submit" class="btn btn-purple btn-sm">Publicar comentário</button>
                </form>
            <?php else: ?>
                <p class="text-muted small mb-3">Você já comentou nesta ONG. Edite ou exclua seu comentário abaixo.</p>
            <?php endif; ?>
        <?php elseif (!usuario_logado()): ?>
            <p class="text-muted small mb-3"><a href="login.php" style="color:var(--purple-main);font-weight:700;">Entre com sua conta de doador</a> para deixar um comentário.</p>
        <?php endif; ?>

        <?php if (empty($comentarios)): ?>
            <p class="empty-state">Ainda não há comentários sobre esta ONG.</p>
        <?php else: ?>
            <div class="comentarios-lista">
                <?php foreach ($comentarios as $cm): ?>
                    <?php $souAutor = usuario_logado() && (int)usuario_atual()['cd_usuario'] === (int)$cm['cd_usuario']; ?>
                    <div class="comentario-item">
                        <img src="<?= !empty($cm['caminho_foto_perfil']) ? h('uploads/doador_perfil/' . $cm['caminho_foto_perfil']) : 'assets/img/doador-padrao.svg' ?>" alt="">
                        <div class="comentario-corpo">
                            <div class="comentario-cabecalho">
                                <span class="comentario-autor"><?= h($cm['nm_usuario']) ?></span>
                                <span class="comentario-data"><?= data_br($cm['dt_criacao'], true) ?><?= $cm['dt_atualizacao'] > $cm['dt_criacao'] ? ' (editado)' : '' ?></span>
                            </div>
                            <?php if ($souAutor && isset($_GET['editar_comentario']) && (int)$_GET['editar_comentario'] === (int)$cm['cd_comentario']): ?>
                                <form action="actions/comentario_ong_salvar.php" method="POST" class="mt-1">
                                    <?php campo_csrf(); ?>
                                    <input type="hidden" name="cd_ong" value="<?= (int)$id ?>">
                                    <input type="hidden" name="cd_comentario" value="<?= (int)$cm['cd_comentario'] ?>">
                                    <textarea name="comentario" class="field" rows="2" maxlength="1000" required><?= h($cm['comentario']) ?></textarea>
                                    <button type="submit" class="btn btn-purple btn-sm">Salvar</button>
                                    <a href="ong.php?id=<?= (int)$id ?>#comentarios" class="btn btn-outline btn-sm">Cancelar</a>
                                </form>
                            <?php else: ?>
                                <p><?= h($cm['comentario']) ?></p>
                                <?php if ($souAutor): ?>
                                    <div class="comentario-acoes">
                                        <a href="ong.php?id=<?= (int)$id ?>&editar_comentario=<?= (int)$cm['cd_comentario'] ?>#comentarios">Editar</a>
                                        <form action="actions/comentario_ong_excluir.php" method="POST" onsubmit="return confirm('Excluir seu comentário?')">
                                            <?php campo_csrf(); ?>
                                            <input type="hidden" name="id" value="<?= (int)$cm['cd_comentario'] ?>">
                                            <button type="submit" class="link-remover">Excluir</button>
                                        </form>
                                    </div>
                                <?php elseif (usuario_logado() && usuario_atual()['tipo_usuario'] === 'admin'): ?>
                                    <div class="comentario-acoes">
                                        <form action="actions/comentario_ong_moderar.php" method="POST" onsubmit="return confirm('Remover este comentário por moderação?')">
                                            <?php campo_csrf(); ?>
                                            <input type="hidden" name="id" value="<?= (int)$cm['cd_comentario'] ?>">
                                            <button type="submit" class="link-remover">Remover (moderação)</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function abrirGaleriaModal(src, desc) {
    const modal = document.getElementById('galeriaModal');
    document.getElementById('galeriaModalImg').src = src;
    document.getElementById('galeriaModalDesc').textContent = desc || '';
    modal.classList.add('aberto');
}
function fecharGaleriaModal(e) {
    if (e.target.id === 'galeriaModal' || e.target.classList.contains('galeria-modal-fechar')) {
        document.getElementById('galeriaModal').classList.remove('aberto');
    }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
