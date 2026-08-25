<?php
require_once __DIR__ . '/includes/functions.php';
if (usuario_logado()) redirecionar('index.php');

$tipo = ($_GET['tipo'] ?? 'doador') === 'ong' ? 'ong' : 'doador';
$tituloPagina = 'Cadastro';
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-narrow">
    <div class="text-center mb-3">
        <h2 class="fw-bold" style="color:var(--purple-dark);">Criar conta</h2>
        <p class="text-muted small">Cadastre-se como doador ou como ONG</p>
    </div>

    <div class="flex gap-1 mb-4" style="justify-content:center;">
        <a href="?tipo=doador" class="btn <?= $tipo === 'doador' ? 'btn-purple' : 'btn-outline' ?>">SOU DOADOR</a>
        <a href="?tipo=ong" class="btn <?= $tipo === 'ong' ? 'btn-purple' : 'btn-outline' ?>">SOU ONG</a>
    </div>

    <form action="processar_cadastro.php" method="POST">
        <?php campo_csrf(); ?>
        <input type="hidden" name="tipo" value="<?= h($tipo) ?>">

        <label class="field-label"><?= $tipo === 'ong' ? 'NOME DA INSTITUIÇÃO' : 'NOME COMPLETO' ?></label>
        <input type="text" name="nome" class="field" required>

        <label class="field-label">E-MAIL</label>
        <input type="email" name="email" class="field" required>

        <?php if ($tipo === 'doador'): ?>
            <label class="field-label">CPF (somente números)</label>
            <input type="text" name="cpf" class="field" maxlength="11" pattern="\d{11}" required>
        <?php else: ?>
            <label class="field-label">CNPJ</label>
            <input type="text" name="cnpj" class="field" maxlength="18" placeholder="00.000.000/0001-00" required>

            <label class="field-label">CATEGORIA DE ATUAÇÃO</label>
            <input type="text" name="categoria" class="field" placeholder="Ex: Combate à fome, Assistência social..." required>
        <?php endif; ?>

        <div class="form-row">
            <div>
                <label class="field-label">TELEFONE (somente números)</label>
                <input type="text" name="telefone" class="field" maxlength="11" required>
            </div>
            <div>
                <label class="field-label">CEP</label>
                <input type="text" name="cep" class="field" maxlength="8" required>
            </div>
        </div>

        <label class="field-label">NÚMERO DO ENDEREÇO</label>
        <input type="number" name="numero_endereco" class="field" required>

        <label class="field-label">SENHA</label>
        <input type="password" name="senha" class="field" minlength="6" required>

        <label class="field-label">REPETIR SENHA</label>
        <input type="password" name="repetir_senha" class="field" minlength="6" required>

        <button type="submit" class="btn btn-purple btn-block">CADASTRAR</button>
    </form>

    <p class="text-center small text-muted mt-3">
        Já tem cadastro? <a href="login.php" style="color:var(--purple-main);font-weight:700;">Clique aqui</a>
    </p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
