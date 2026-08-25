<?php
require_once __DIR__ . '/includes/functions.php';
exigir_tipo('ong');

$usuario = usuario_atual();
$ong = ong_do_usuario_logado($pdo);

if (!$ong) {
    flash('Perfil de ONG não encontrado.', 'danger');
    redirecionar('index.php');
}

$secao = $_GET['secao'] ?? 'painel';
// As abas de Estoque, Assistidos, Entregas e Documentos foram retiradas da
// navegação da ONG. Os dados e os scripts em actions/ continuam intactos no
// banco (não foram removidos), então links antigos/salvos apenas voltam ao painel.
if (in_array($secao, ['estoque', 'assistidos', 'entregas', 'documentos'], true)) {
    redirecionar('painel_ong.php');
}
$tituloPagina = 'Painel da ONG';
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-page">
    <div class="dash-wrap">
        <div class="dash-sidebar">
            <a href="?secao=painel" class="sidebar-link <?= $secao === 'painel' ? 'active' : '' ?>">Painel</a>
            <a href="?secao=campanhas" class="sidebar-link <?= $secao === 'campanhas' ? 'active' : '' ?>">Campanhas</a>
            <a href="?secao=interessados" class="sidebar-link <?= $secao === 'interessados' ? 'active' : '' ?>">Pessoas Interessadas</a>
            <a href="?secao=perfil" class="sidebar-link <?= $secao === 'perfil' ? 'active' : '' ?>">Meu Perfil</a>
            <a href="?secao=galeria" class="sidebar-link <?= $secao === 'galeria' ? 'active' : '' ?>">Galeria de Fotos</a>
            <a href="logout.php" class="sidebar-link logout">Sair</a>
        </div>

        <div class="dash-content">
        <?php if ($secao === 'painel'): ?>

            <h3 class="section-title">Resumo</h3>
            <?php
            $campanhasAtivas = $pdo->prepare("SELECT COUNT(*) n FROM tb_campanha WHERE tb_perfil_ong_cd_ong=? AND status='ativa'");
            $campanhasAtivas->execute([$ong['cd_ong']]);
            $totalCampanhas = $campanhasAtivas->fetch()['n'];

            $interessadosStmt = $pdo->prepare("SELECT COUNT(*) n FROM tb_interesse WHERE fk_cd_ong=?");
            $interessadosStmt->execute([$ong['cd_ong']]);
            $totalInteressados = $interessadosStmt->fetch()['n'];

            $novosStmt = $pdo->prepare("SELECT COUNT(*) n FROM tb_interesse WHERE fk_cd_ong=? AND status='novo'");
            $novosStmt->execute([$ong['cd_ong']]);
            $totalNovos = $novosStmt->fetch()['n'];

            $familias = $pdo->prepare("SELECT COUNT(*) n FROM tb_assistido WHERE tb_perfil_ong_cd_ong=? AND st_assistido=1");
            $familias->execute([$ong['cd_ong']]);
            $totalFamilias = $familias->fetch()['n'];
            ?>
            <?php if ($ong['st_validacao'] === 'reprovado'): ?>
                <div class="alert alert-danger">Sua ONG está <strong>reprovada</strong> pelo administrador. Seu perfil não aparece publicamente e todas as suas campanhas foram desabilitadas automaticamente. <a href="?secao=campanhas" style="color:var(--danger);text-decoration:underline;">Ver campanhas</a></div>
            <?php elseif ($ong['st_validacao'] !== 'aprovado'): ?>
                <div class="alert alert-warning">Sua ONG está com o cadastro <strong><?= h($ong['st_validacao']) ?></strong>. Enquanto aguarda aprovação, seu perfil não aparece publicamente para doadores.</div>
            <?php endif; ?>
            <div class="grid grid-4">
                <div class="card card-stat"><h5>Campanhas Ativas</h5><h2><?= (int)$totalCampanhas ?></h2></div>
                <div class="card card-stat"><h5>Pessoas Interessadas</h5><h2><?= (int)$totalInteressados ?></h2></div>
                <div class="card card-stat"><h5>Novos Contatos</h5><h2><?= (int)$totalNovos ?></h2></div>
                <div class="card card-stat"><h5>Famílias Atendidas</h5><h2><?= (int)$totalFamilias ?></h2></div>
            </div>

        <?php elseif ($secao === 'campanhas'): ?>

            <div class="flex-between mb-3">
                <h3 class="section-title" style="margin-bottom:0;">Campanhas</h3>
            </div>

            <?php if ($ong['st_validacao'] === 'reprovado'): ?>
                <div class="alert alert-danger">
                    Sua ONG está <strong>reprovada</strong> pelo administrador. Por isso, todas as suas campanhas foram desabilitadas e não aparecem mais para os doadores, e não é possível criar ou reativar campanhas enquanto essa situação não mudar.
                </div>
            <?php elseif ($ong['st_validacao'] === 'pendente'): ?>
                <div class="alert alert-warning">
                    Sua ONG ainda está aguardando aprovação do administrador. Você já pode criar campanhas, mas elas só ficarão visíveis publicamente depois da aprovação.
                </div>
            <?php endif; ?>

            <?php if ($ong['st_validacao'] === 'aprovado'): ?>
            <div class="card mb-4" style="max-width:600px;">
                <h4 class="fw-bold mb-2" style="font-size:1rem;color:var(--purple-dark);">Nova campanha</h4>
                <form action="actions/campanha_criar.php" method="POST">
                    <?php campo_csrf(); ?>
                    <label class="field-label">TÍTULO DA CAMPANHA</label>
                    <input type="text" name="titulo" class="field" placeholder="Ex: Arrecadação de Alimentos de Inverno" required>

                    <label class="field-label">DESCRIÇÃO DA CAUSA</label>
                    <textarea name="descricao" class="field" rows="3" placeholder="Descreva os objetivos da campanha..." required></textarea>

                    <label class="field-label">META DE ARRECADAÇÃO (R$)</label>
                    <input type="number" name="meta" class="field" min="1" step="0.01" placeholder="Ex: 5000.00" required>

                    <button type="submit" class="btn btn-purple">Criar Campanha</button>
                </form>
            </div>
            <?php endif; ?>

            <?php
            $stmt = $pdo->prepare('SELECT * FROM tb_campanha WHERE tb_perfil_ong_cd_ong=? ORDER BY dt_criacao DESC');
            $stmt->execute([$ong['cd_ong']]);
            $campanhas = $stmt->fetchAll();
            $badgesCampanha = ['ativa' => 'success', 'concluida' => 'info', 'cancelada' => 'danger', 'suspensa' => 'danger'];
            $campanhaAberta = (int)($_GET['campanha'] ?? 0);
            ?>
            <div class="grid grid-3">
                <?php if (empty($campanhas)): ?>
                    <p class="empty-state">Você ainda não criou nenhuma campanha.</p>
                <?php endif; ?>
                <?php foreach ($campanhas as $c): ?>
                    <div class="card campanha-card">
                        <span class="badge badge-<?= $badgesCampanha[$c['status']] ?? 'info' ?>" style="align-self:flex-start;"><?= $c['status'] === 'suspensa' ? 'Suspensa (ONG reprovada)' : ucfirst($c['status']) ?></span>
                        <h3><?= h($c['titulo']) ?></h3>
                        <p><?= h(mb_strimwidth($c['descricao'], 0, 90, '...')) ?></p>
                        <div class="progress-outer"><div class="progress-inner" style="width:<?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%"></div></div>
                        <div class="progress-meta"><span><?= moeda($c['arrecadado']) ?> / <?= moeda($c['meta']) ?></span><span><?= progresso_campanha($c['arrecadado'], $c['meta']) ?>%</span></div>
                        <div class="flex gap-1 flex-wrap">
                            <?php if ($c['status'] === 'ativa'): ?>
                                <?php botao_acao('actions/campanha_status.php', ['id' => $c['cd_campanha'], 'status' => 'concluida'], 'Concluir'); ?>
                                <?php botao_acao('actions/campanha_status.php', ['id' => $c['cd_campanha'], 'status' => 'cancelada'], 'Cancelar', 'btn btn-danger btn-sm'); ?>
                            <?php elseif ($ong['st_validacao'] === 'aprovado'): ?>
                                <?php botao_acao('actions/campanha_status.php', ['id' => $c['cd_campanha'], 'status' => 'ativa'], 'Reativar'); ?>
                            <?php else: ?>
                                <span class="small text-muted">Indisponível enquanto a ONG estiver <?= h($ong['st_validacao']) ?></span>
                            <?php endif; ?>
                            <a href="?secao=campanhas&campanha=<?= $campanhaAberta === (int)$c['cd_campanha'] ? '' : (int)$c['cd_campanha'] ?>" class="btn btn-outline btn-sm">
                                <?= $campanhaAberta === (int)$c['cd_campanha'] ? 'Fechar metas' : 'Gerenciar metas' ?>
                            </a>
                        </div>

                        <?php if ($campanhaAberta === (int)$c['cd_campanha']): ?>
                            <div class="metas-painel">
                                <h5 class="fw-bold" style="font-size:.85rem;color:var(--purple-dark);margin:10px 0 6px;">Metas desta campanha</h5>
                                <?php
                                $metas = metas_da_campanha($pdo, $c['cd_campanha']);
                                $temMetaDinheiro = false;
                                foreach ($metas as $m) { if ($m['tipo_meta'] === 'dinheiro') $temMetaDinheiro = true; }
                                ?>
                                <?php if (empty($metas)): ?>
                                    <p class="text-muted small">Nenhuma meta cadastrada ainda.</p>
                                <?php endif; ?>
                                <?php foreach ($metas as $m): ?>
                                    <div class="meta-item">
                                        <div class="flex-between" style="align-items:center;">
                                            <strong class="small"><?= h($m['nome_meta']) ?></strong>
                                            <span class="small text-muted"><?= progresso_meta($m) ?>%</span>
                                        </div>
                                        <div class="progress-outer" style="height:8px;"><div class="progress-inner" style="width:<?= progresso_meta($m) ?>%"></div></div>
                                        <div class="progress-meta small"><span><?= h(rotulo_progresso_meta($m)) ?></span></div>
                                        <form action="actions/meta_campanha_atualizar.php" method="POST" class="flex gap-1 mt-1" style="align-items:center;">
                                            <?php campo_csrf(); ?>
                                            <input type="hidden" name="cd_meta" value="<?= (int)$m['cd_meta'] ?>">
                                            <?php if ($m['tipo_meta'] === 'dinheiro'): ?>
                                                <label class="small text-muted" style="margin:0;">Arrecadado (R$)</label>
                                                <input type="number" step="0.01" min="0" name="valor_atual" class="field" style="margin-bottom:0;width:120px;" value="<?= h($m['valor_atual']) ?>">
                                            <?php else: ?>
                                                <label class="small text-muted" style="margin:0;">Recebido</label>
                                                <input type="number" min="0" name="quantidade_atual" class="field" style="margin-bottom:0;width:90px;" value="<?= (int)$m['quantidade_atual'] ?>">
                                            <?php endif; ?>
                                            <button type="submit" class="btn btn-outline btn-sm">Atualizar</button>
                                            <?php botao_acao('actions/meta_campanha_excluir.php', ['id' => $m['cd_meta']], 'Remover', 'btn btn-danger btn-sm', 'Remover esta meta da campanha?'); ?>
                                        </form>
                                    </div>
                                <?php endforeach; ?>

                                <h5 class="fw-bold" style="font-size:.85rem;color:var(--purple-dark);margin:14px 0 6px;">Adicionar nova meta</h5>
                                <form action="actions/meta_campanha_criar.php" method="POST" class="meta-form-nova">
                                    <?php campo_csrf(); ?>
                                    <input type="hidden" name="cd_campanha" value="<?= (int)$c['cd_campanha'] ?>">
                                    <label class="field-label">NOME DA META</label>
                                    <input type="text" name="nome_meta" class="field" placeholder="Ex: Cestas básicas, Cobertores..." required>

                                    <label class="field-label">TIPO DE META</label>
                                    <select name="tipo_meta" class="field" onchange="this.closest('form').querySelectorAll('.meta-campo-dinheiro,.meta-campo-quantidade').forEach(function(el){el.style.display='none';}); this.closest('form').querySelector('.meta-campo-' + this.value).style.display='block';">
                                        <?php if (!$temMetaDinheiro): ?><option value="dinheiro">Dinheiro</option><?php endif; ?>
                                        <option value="quantidade" <?= $temMetaDinheiro ? 'selected' : '' ?>>Quantidade / Itens</option>
                                    </select>

                                    <div class="meta-campo-dinheiro" style="display:<?= $temMetaDinheiro ? 'none' : 'block' ?>;">
                                        <label class="field-label">VALOR NECESSÁRIO (R$)</label>
                                        <input type="number" step="0.01" min="0" name="valor_necessario" class="field" placeholder="Ex: 10000.00">
                                    </div>
                                    <div class="meta-campo-quantidade" style="display:<?= $temMetaDinheiro ? 'block' : 'none' ?>;">
                                        <label class="field-label">UNIDADE</label>
                                        <input type="text" name="unidade_meta" class="field" list="unidades-sugeridas" placeholder="Ex: cestas básicas, cobertores, kg, litros">
                                        <datalist id="unidades-sugeridas">
                                            <?php foreach (unidades_meta_sugeridas() as $u): ?><option value="<?= h($u) ?>"><?php endforeach; ?>
                                        </datalist>
                                        <label class="field-label">QUANTIDADE NECESSÁRIA</label>
                                        <input type="number" min="1" name="quantidade_necessaria" class="field" placeholder="Ex: 100">
                                    </div>

                                    <button type="submit" class="btn btn-purple btn-sm">Adicionar Meta</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($secao === 'interessados'): ?>

            <h3 class="section-title">Pessoas Interessadas em Ajudar</h3>
            <p class="text-muted small mb-3">Estas pessoas clicaram em "Quero ajudar" e concordaram em compartilhar o contato com sua ONG. Isso <strong>não é uma doação confirmada</strong> — entre em contato para combinar os detalhes.</p>
            <?php
            $stmt = $pdo->prepare(
                "SELECT i.*, c.titulo AS titulo_campanha, u.caminho_foto_perfil, u.bio_doador FROM tb_interesse i
                 LEFT JOIN tb_campanha c ON c.cd_campanha = i.cd_campanha
                 JOIN tb_usuario u ON u.cd_usuario = i.fk_usuario_doador
                 WHERE i.fk_cd_ong = ? ORDER BY i.dt_criacao DESC"
            );
            $stmt->execute([$ong['cd_ong']]);
            $interessados = $stmt->fetchAll();
            ?>
            <?php if (empty($interessados)): ?>
                <p class="empty-state">Ninguém demonstrou interesse ainda. Assim que alguém clicar em "Quero ajudar" numa das suas campanhas, o contato aparece aqui.</p>
            <?php else: ?>
                <?php foreach ($interessados as $i): ?>
                    <a href="doador_perfil.php?id=<?= (int)$i['fk_usuario_doador'] ?>" class="interessado-card">
                        <img src="<?= !empty($i['caminho_foto_perfil']) ? h('uploads/doador_perfil/' . $i['caminho_foto_perfil']) : 'assets/img/doador-padrao.svg' ?>" alt="">
                        <div class="interessado-info">
                            <strong><?= h($i['nome_doador']) ?></strong>
                            <span class="small text-muted">
                                <?= h(rotulo_tipo_ajuda($i['tipo_ajuda'])) ?><?= $i['titulo_campanha'] ? ' · ' . h($i['titulo_campanha']) : '' ?> · <?= data_br($i['dt_criacao'], true) ?>
                            </span>
                            <?php if ($i['mensagem']): ?>
                                <span class="small" style="display:block;margin-top:2px;"><?= h(mb_strimwidth($i['mensagem'], 0, 90, '...')) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="badge badge-<?= badge_status_interesse($i['status']) ?>"><?= rotulo_status_interesse($i['status']) ?></span>
                        <span class="interessado-seta">›</span>
                    </a>
                <?php endforeach; ?>

                <h4 class="fw-bold mt-4 mb-2" style="font-size:.9rem;color:var(--purple-dark);">Atualizar status de contato</h4>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Interessado</th><th>Campanha</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($interessados as $i): ?>
                            <tr>
                                <td><?= h($i['nome_doador']) ?></td>
                                <td><?= h($i['titulo_campanha'] ?? '-') ?></td>
                                <td>
                                    <form action="actions/interesse_status.php" method="POST">
                                        <?php campo_csrf(); ?>
                                        <input type="hidden" name="id" value="<?= (int)$i['cd_interesse'] ?>">
                                        <select name="status" class="field" style="margin-bottom:0;padding:4px 6px;font-size:.75rem;" onchange="this.form.submit()">
                                            <option value="novo" <?= $i['status']==='novo'?'selected':'' ?>>Novo</option>
                                            <option value="em_contato" <?= $i['status']==='em_contato'?'selected':'' ?>>Em contato</option>
                                            <option value="concluido" <?= $i['status']==='concluido'?'selected':'' ?>>Concluído</option>
                                            <option value="sem_retorno" <?= $i['status']==='sem_retorno'?'selected':'' ?>>Sem retorno</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        <?php elseif ($secao === 'perfil'): ?>

            <h3 class="section-title">Meu Perfil</h3>

            <div class="card mb-3" style="max-width:560px;">
                <h4 class="fw-bold mb-2" style="font-size:.95rem;color:var(--purple-dark);">Foto de perfil</h4>
                <div class="flex gap-2" style="align-items:center;flex-wrap:wrap;">
                    <img src="<?= $ong['foto_perfil'] ? h('uploads/ong_perfil/' . $ong['foto_perfil']) : 'assets/img/ong-padrao.svg' ?>" alt="Foto atual" class="ong-perfil-foto" style="width:76px;height:76px;">
                    <div class="flex-col gap-1" style="flex:1;min-width:220px;">
                        <form action="actions/ong_foto_perfil.php" method="POST" enctype="multipart/form-data" class="flex gap-1" style="flex-wrap:wrap;align-items:center;">
                            <?php campo_csrf(); ?>
                            <input type="hidden" name="acao" value="enviar">
                            <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" required style="max-width:220px;">
                            <button type="submit" class="btn btn-outline btn-sm">Enviar/Substituir</button>
                        </form>
                        <?php if ($ong['foto_perfil']): ?>
                            <form action="actions/ong_foto_perfil.php" method="POST">
                                <?php campo_csrf(); ?>
                                <input type="hidden" name="acao" value="remover">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remover a foto de perfil?')">Remover foto</button>
                            </form>
                        <?php endif; ?>
                        <span class="small text-muted">JPG, JPEG, PNG ou WebP, até 5MB.</span>
                    </div>
                </div>
            </div>

            <div class="card" style="max-width:560px;">
                <form action="actions/perfil_ong_atualizar.php" method="POST">
                    <?php campo_csrf(); ?>
                    <label class="field-label">NOME DA INSTITUIÇÃO</label>
                    <input type="text" name="nm_ong" class="field" value="<?= h($ong['nm_ong']) ?>" required>

                    <label class="field-label">CNPJ</label>
                    <input type="text" class="field" value="<?= h($ong['cnpj_ong']) ?>" disabled>

                    <label class="field-label">CATEGORIA DE ATUAÇÃO</label>
                    <input type="text" name="categoria_atuacao" class="field" value="<?= h($ong['categoria_atuacao']) ?>">

                    <div class="form-row">
                        <div>
                            <label class="field-label">TELEFONE</label>
                            <input type="text" name="nr_telefone" class="field" value="<?= h($ong['nr_telefone']) ?>">
                        </div>
                        <div>
                            <label class="field-label">CEP</label>
                            <input type="text" name="cep_endereco" class="field" value="<?= h($ong['cep_endereco']) ?>">
                        </div>
                        <div>
                            <label class="field-label">NÚMERO</label>
                            <input type="number" name="nr_endereco" class="field" value="<?= h($ong['nr_endereco']) ?>">
                        </div>
                    </div>

                    <label class="field-label">E-MAIL DE LOGIN</label>
                    <input type="email" name="email" class="field" value="<?= h($usuario['email']) ?>" required>

                    <h4 class="fw-bold mt-3 mb-2" style="font-size:.95rem;color:var(--purple-dark);">Canais para o doador te encontrar</h4>
                    <div class="form-row">
                        <div>
                            <label class="field-label">WHATSAPP</label>
                            <input type="text" name="whatsapp" class="field" value="<?= h($ong['whatsapp'] ?? '') ?>" placeholder="Só números, com DDD">
                        </div>
                        <div>
                            <label class="field-label">E-MAIL PÚBLICO</label>
                            <input type="email" name="email_contato" class="field" value="<?= h($ong['email_contato'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="field-label">INSTAGRAM</label>
                            <input type="text" name="instagram" class="field" value="<?= h($ong['instagram'] ?? '') ?>" placeholder="@suaong">
                        </div>
                        <div>
                            <label class="field-label">FACEBOOK</label>
                            <input type="text" name="facebook" class="field" value="<?= h($ong['facebook'] ?? '') ?>">
                        </div>
                    </div>
                    <label class="field-label">SITE</label>
                    <input type="text" name="site" class="field" value="<?= h($ong['site'] ?? '') ?>" placeholder="https://">

                    <label class="field-label">CIDADE</label>
                    <input type="text" name="cidade" class="field" value="<?= h($ong['cidade'] ?? '') ?>">

                    <label class="field-label">SOBRE A ONG</label>
                    <textarea name="sobre_ong" class="field" placeholder="Missão e história da instituição"><?= h($ong['sobre_ong'] ?? '') ?></textarea>

                    <label class="field-label">FORMAS DE AJUDA ACEITAS</label>
                    <div class="flex flex-wrap gap-2 mb-2">
                        <label><input type="checkbox" name="aceita_dinheiro" value="1" <?= !empty($ong['aceita_dinheiro']) ? 'checked' : '' ?>> Dinheiro</label>
                        <label><input type="checkbox" name="aceita_alimentos" value="1" <?= !empty($ong['aceita_alimentos']) ? 'checked' : '' ?>> Alimentos</label>
                        <label><input type="checkbox" name="aceita_roupas" value="1" <?= !empty($ong['aceita_roupas']) ? 'checked' : '' ?>> Roupas</label>
                        <label><input type="checkbox" name="aceita_materiais" value="1" <?= !empty($ong['aceita_materiais']) ? 'checked' : '' ?>> Materiais</label>
                        <label><input type="checkbox" name="aceita_voluntario" value="1" <?= !empty($ong['aceita_voluntario']) ? 'checked' : '' ?>> Voluntariado</label>
                    </div>

                    <label class="field-label">NOVA SENHA (deixe em branco para manter a atual)</label>
                    <input type="password" name="senha" class="field" minlength="6">

                    <button type="submit" class="btn btn-purple">Atualizar Dados</button>
                </form>
            </div>

            <div class="mt-3 small text-muted">
                Situação do cadastro:
                <span class="badge badge-<?= $ong['st_validacao']==='aprovado'?'success':($ong['st_validacao']==='pendente'?'warning':'danger') ?>"><?= ucfirst($ong['st_validacao']) ?></span>
            </div>

        <?php elseif ($secao === 'galeria'): ?>

            <h3 class="section-title">Galeria de Fotos</h3>
            <p class="text-muted small mb-3">Mostre para os doadores um pouco do trabalho da sua ONG: eventos, entregas, campanhas e ações sociais. Essas fotos aparecem no seu perfil público, em "Nossas ações".</p>

            <div class="card mb-4" style="max-width:560px;">
                <h4 class="fw-bold mb-2" style="font-size:.95rem;color:var(--purple-dark);">Adicionar foto</h4>
                <form action="actions/galeria_adicionar.php" method="POST" enctype="multipart/form-data">
                    <?php campo_csrf(); ?>
                    <input type="file" name="foto" class="field" accept=".jpg,.jpeg,.png,.webp" required>
                    <label class="field-label">DESCRIÇÃO (OPCIONAL)</label>
                    <input type="text" name="descricao" class="field" maxlength="255" placeholder="Ex: Entrega de cestas básicas em julho/2026">
                    <button type="submit" class="btn btn-purple">Adicionar Foto</button>
                    <span class="small text-muted" style="display:block;margin-top:6px;">JPG, JPEG, PNG ou WebP, até 5MB.</span>
                </form>
            </div>

            <?php
            $stmt = $pdo->prepare('SELECT * FROM tb_galeria_ong WHERE tb_perfil_ong_cd_ong = ? ORDER BY ordem ASC, dt_upload DESC');
            $stmt->execute([$ong['cd_ong']]);
            $fotosGaleria = $stmt->fetchAll();
            ?>
            <?php if (empty($fotosGaleria)): ?>
                <p class="empty-state">Você ainda não adicionou nenhuma foto à galeria.</p>
            <?php else: ?>
                <div class="galeria-admin-grid">
                    <?php foreach ($fotosGaleria as $foto): ?>
                        <div class="galeria-admin-item">
                            <img src="uploads/ong_galeria/<?= h($foto['arquivo']) ?>" alt="<?= h($foto['descricao'] ?: 'Foto da galeria') ?>">
                            <form action="actions/galeria_excluir.php" method="POST" class="inline-form">
                                <?php campo_csrf(); ?>
                                <input type="hidden" name="id" value="<?= (int)$foto['cd_foto'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Excluir esta foto?')">Excluir</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
