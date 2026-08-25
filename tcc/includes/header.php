<?php
require_once __DIR__ . '/functions.php';
$flash = pegar_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($tituloPagina) ? h($tituloPagina) . ' - ' : '' ?>Conectando Solidariedade</title>
    <link rel="icon" href="<?= h($basePath ?? '') ?>assets/img/logo.jpeg">
    <link rel="stylesheet" href="<?= h($basePath ?? '') ?>assets/css/style.css">
</head>
<body>

<header class="topbar">
    <a href="<?= h($basePath ?? '') ?>index.php" class="brand">
        <img src="<?= h($basePath ?? '') ?>assets/img/logosf.jpeg" alt="Conectando Solidariedade">
        CONECTANDO SOLIDARIEDADE
    </a>

    <div class="busca-global" id="buscaGlobalWrap">
        <input type="text" id="buscaGlobalInput" autocomplete="off" placeholder="Buscar campanhas, ONGs ou causas...">
        <div class="busca-global-resultados" id="buscaGlobalResultados"></div>
    </div>

    <nav>
        <a href="<?= h($basePath ?? '') ?>index.php">Início</a>
        <a href="<?= h($basePath ?? '') ?>campanhas.php">Campanhas</a>
        <a href="<?= h($basePath ?? '') ?>ongs.php">ONGs</a>
        <?php if (usuario_logado()): ?>
            <?php $u = usuario_atual(); ?>
            <?php
                $paginaPainel = 'painel_doador.php';
                if ($u['tipo_usuario'] === 'ong') $paginaPainel = 'painel_ong.php';
                if ($u['tipo_usuario'] === 'admin') $paginaPainel = 'painel_admin.php';
            ?>
            <a href="<?= h($basePath ?? '') ?><?= $paginaPainel ?>" class="user-pill">Olá, <?= h(explode(' ', $u['nm_usuario'])[0]) ?></a>
            <a href="<?= h($basePath ?? '') ?>logout.php" class="btn-outline-topbar">Sair</a>
        <?php else: ?>
            <a href="<?= h($basePath ?? '') ?>cadastro.php" class="btn-outline-topbar">Cadastrar</a>
            <a href="<?= h($basePath ?? '') ?>login.php" class="btn-fill-topbar">Entrar</a>
        <?php endif; ?>
    </nav>
</header>

<main class="main-content">
<?php if ($flash): ?>
    <div class="container-page" style="padding-bottom:0;">
        <div class="alert alert-<?= h($flash['tipo']) ?>"><?= h($flash['mensagem']) ?></div>
    </div>
<?php endif; ?>
