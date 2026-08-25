<?php
require_once __DIR__ . '/includes/functions.php';
exigir_tipo('doador');

$usuario = usuario_atual();
$secao = $_GET['secao'] ?? 'minhas_doacoes';
$tituloPagina = 'Painel do Doador';
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-page">
    <div class="dash-wrap">
        <div class="dash-sidebar">
            <a href="?secao=minhas_doacoes" class="sidebar-link <?= $secao === 'minhas_doacoes' ? 'active' : '' ?>">Minhas Manifestações de Interesse</a>
            <a href="?secao=meu_perfil" class="sidebar-link <?= $secao === 'meu_perfil' ? 'active' : '' ?>">Meu Perfil</a>
            <a href="logout.php" class="sidebar-link logout">Sair</a>
        </div>

        <div class="dash-content">
            <?php if ($secao === 'minhas_doacoes'): ?>
                <h3 class="section-title">Minhas Manifestações de Interesse</h3>
                <p class="text-muted small mb-3">Aqui estão as campanhas em que você clicou em "Quero ajudar". A ONG recebeu seus contatos e pode falar com você; use os canais abaixo para você também entrar em contato com ela.</p>
                <?php
                $stmt = $pdo->prepare(
                    "SELECT i.*, o.nm_ong, o.whatsapp, o.nr_telefone, o.email_contato, o.instagram, o.site, o.cd_ong,
                            c.titulo AS titulo_campanha
                     FROM tb_interesse i
                     JOIN tb_perfil_ong o ON o.cd_ong = i.fk_cd_ong
                     LEFT JOIN tb_campanha c ON c.cd_campanha = i.cd_campanha
                     WHERE i.fk_usuario_doador = ? ORDER BY i.dt_criacao DESC"
                );
                $stmt->execute([$usuario['cd_usuario']]);
                $interesses = $stmt->fetchAll();
                ?>
                <?php if (empty($interesses)): ?>
                    <p class="empty-state">Você ainda não manifestou interesse em nenhuma campanha. <a href="campanhas.php" style="color:var(--purple-main);font-weight:700;">Ver campanhas</a></p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>ONG</th><th>Campanha</th><th>Forma de ajuda</th><th>Data</th><th>Status</th><th>Fale com a ONG</th></tr></thead>
                            <tbody>
                            <?php foreach ($interesses as $i): ?>
                                <?php $msgWpp = 'Olá! Sou ' . $usuario['nm_usuario'] . ', manifestei interesse em ajudar na campanha "' . ($i['titulo_campanha'] ?? '') . '" pelo Conectando Solidariedade.'; ?>
                                <tr>
                                    <td><a href="ong.php?id=<?= (int)$i['cd_ong'] ?>" style="color:var(--purple-main);font-weight:700;"><?= h($i['nm_ong']) ?></a></td>
                                    <td><?= h($i['titulo_campanha'] ?? '-') ?></td>
                                    <td><?= h(rotulo_tipo_ajuda($i['tipo_ajuda'])) ?></td>
                                    <td><?= data_br($i['dt_criacao'], true) ?></td>
                                    <td><span class="badge badge-<?= badge_status_interesse($i['status']) ?>"><?= rotulo_status_interesse($i['status']) ?></span></td>
                                    <td class="small">
                                        <?php if ($i['whatsapp']): ?>
                                            <a href="<?= h(link_whatsapp($i['whatsapp'], $msgWpp)) ?>" target="_blank">WhatsApp</a>
                                        <?php elseif ($i['email_contato']): ?>
                                            <a href="mailto:<?= h($i['email_contato']) ?>">E-mail</a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($secao === 'meu_perfil'): ?>
                <h3 class="section-title">Meu Perfil</h3>

                <div class="card mb-3" style="max-width:520px;">
                    <h4 class="fw-bold mb-2" style="font-size:.95rem;color:var(--purple-dark);">Foto de perfil</h4>
                    <div class="flex gap-2" style="align-items:center;flex-wrap:wrap;">
                        <img src="<?= !empty($usuario['caminho_foto_perfil']) ? h('uploads/doador_perfil/' . $usuario['caminho_foto_perfil']) : 'assets/img/doador-padrao.svg' ?>" alt="Foto atual" class="doador-foto-perfil">
                        <div class="flex-col gap-1" style="flex:1;min-width:220px;">
                            <form action="actions/foto_doador.php" method="POST" enctype="multipart/form-data" class="flex gap-1" style="flex-wrap:wrap;align-items:center;">
                                <?php campo_csrf(); ?>
                                <input type="hidden" name="acao" value="enviar">
                                <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" required style="max-width:220px;">
                                <button type="submit" class="btn btn-outline btn-sm">Enviar/Substituir</button>
                            </form>
                            <?php if (!empty($usuario['caminho_foto_perfil'])): ?>
                                <form action="actions/foto_doador.php" method="POST">
                                    <?php campo_csrf(); ?>
                                    <input type="hidden" name="acao" value="remover">
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remover a foto de perfil?')">Remover foto</button>
                                </form>
                            <?php endif; ?>
                            <span class="small text-muted">JPG, JPEG, PNG ou WebP, até 5MB.</span>
                        </div>
                    </div>
                </div>

                <div class="card mb-3" style="max-width:520px;">
                    <form action="actions/perfil_doador_atualizar.php" method="POST">
                        <?php campo_csrf(); ?>
                        <label class="field-label">NOME COMPLETO</label>
                        <input type="text" name="nome" class="field" value="<?= h($usuario['nm_usuario']) ?>" required>

                        <label class="field-label">E-MAIL</label>
                        <input type="email" name="email" class="field" value="<?= h($usuario['email']) ?>" required>

                        <div class="form-row">
                            <div>
                                <label class="field-label">TELEFONE (WhatsApp principal)</label>
                                <input type="text" name="telefone" class="field" value="<?= h($usuario['telefone']) ?>">
                            </div>
                            <div>
                                <label class="field-label">CEP</label>
                                <input type="text" name="cep" class="field" value="<?= h($usuario['cep_residencia']) ?>">
                            </div>
                        </div>

                        <label class="field-label">NOVA SENHA (deixe em branco para manter a atual)</label>
                        <input type="password" name="senha" class="field" minlength="6">

                        <button type="submit" class="btn btn-purple">Atualizar Dados</button>
                    </form>
                </div>

                <?php $contatosDoador = contatos_do_doador($pdo, $usuario['cd_usuario']); ?>
                <div class="card" style="max-width:520px;">
                    <h4 class="fw-bold mb-2" style="font-size:.95rem;color:var(--purple-dark);">Sobre você e outros contatos</h4>
                    <p class="text-muted small mb-3">Esses dados aparecem no seu perfil público para as ONGs que você demonstrou interesse em ajudar. Preencha só o que quiser compartilhar.</p>
                    <form action="actions/contatos_doador_atualizar.php" method="POST">
                        <?php campo_csrf(); ?>
                        <label class="field-label">SOBRE VOCÊ (OPCIONAL)</label>
                        <textarea name="bio_doador" class="field" rows="2" maxlength="280" placeholder="Uma breve descrição sobre você"><?= h($usuario['bio_doador'] ?? '') ?></textarea>

                        <div class="form-row">
                            <div>
                                <label class="field-label">WHATSAPP</label>
                                <input type="text" name="whatsapp" class="field" value="<?= h($contatosDoador['whatsapp'] ?? '') ?>" placeholder="Só números, com DDD">
                            </div>
                            <div>
                                <label class="field-label">E-MAIL DE CONTATO</label>
                                <input type="email" name="email_contato" class="field" value="<?= h($contatosDoador['email'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div>
                                <label class="field-label">INSTAGRAM</label>
                                <input type="text" name="instagram" class="field" value="<?= h($contatosDoador['instagram'] ?? '') ?>" placeholder="@seuinstagram">
                            </div>
                            <div>
                                <label class="field-label">FACEBOOK</label>
                                <input type="text" name="facebook" class="field" value="<?= h($contatosDoador['facebook'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div>
                                <label class="field-label">TELEGRAM</label>
                                <input type="text" name="telegram" class="field" value="<?= h($contatosDoador['telegram'] ?? '') ?>" placeholder="@seutelegram">
                            </div>
                            <div>
                                <label class="field-label">LINKEDIN</label>
                                <input type="text" name="linkedin" class="field" value="<?= h($contatosDoador['linkedin'] ?? '') ?>">
                            </div>
                        </div>
                        <label class="field-label">SITE</label>
                        <input type="text" name="site" class="field" value="<?= h($contatosDoador['site'] ?? '') ?>" placeholder="https://">

                        <label class="field-label">OUTRO CONTATO</label>
                        <input type="text" name="outro_contato" class="field" value="<?= h($contatosDoador['outro'] ?? '') ?>">

                        <button type="submit" class="btn btn-purple">Salvar Contatos</button>
                    </form>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
