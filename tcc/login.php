<?php
require_once __DIR__ . '/includes/functions.php';
if (usuario_logado()) redirecionar('index.php');
$tituloPagina = 'Entrar';
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container-narrow">
    <div class="text-center mb-4">
        <img src="assets/img/logo.jpeg" alt="Conectando Solidariedade" style="max-width:220px;">
    </div>

    <form action="processar_login.php" method="POST">
        <?php campo_csrf(); ?>
        <label class="field-label">E-MAIL</label>
        <input type="email" name="email" class="field" required>

        <label class="field-label">SENHA</label>
        <input type="password" name="senha" class="field" required>

        <button type="submit" class="btn btn-purple btn-block">ENTRAR</button>
    </form>

    <p class="text-center small text-muted mt-3">
        Ainda não tem cadastro? <a href="cadastro.php" style="color:var(--purple-main);font-weight:700;">Clique aqui</a>
    </p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
