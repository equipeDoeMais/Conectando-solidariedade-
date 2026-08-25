<?php
/**
 * Funções utilitárias usadas em todo o site
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/** Escapa saída para evitar XSS */
function h($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/** Redireciona para outra página e encerra o script */
function redirecionar($url) {
    header('Location: ' . $url);
    exit;
}

/** Grava uma mensagem "flash" na sessão para ser exibida na próxima página */
function flash($mensagem, $tipo = 'success') {
    $_SESSION['flash'] = ['mensagem' => $mensagem, 'tipo' => $tipo];
}

/** Recupera e limpa a mensagem flash da sessão */
function pegar_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Verifica se existe usuário logado */
function usuario_logado() {
    return isset($_SESSION['usuario']);
}

/** Retorna os dados do usuário logado (array da sessão) */
function usuario_atual() {
    return $_SESSION['usuario'] ?? null;
}

/** Gera (ou reaproveita) o token CSRF da sessão atual */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Imprime o campo hidden pronto para uso dentro de um <form> */
function campo_csrf() {
    echo '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/** Valida o token CSRF enviado (POST ou GET). Encerra a requisição se for inválido. */
function validar_csrf() {
    $enviado = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    $esperado = $_SESSION['csrf_token'] ?? '';
    if ($enviado === '' || $esperado === '' || !hash_equals($esperado, $enviado)) {
        flash('Sua sessão expirou ou a requisição é inválida. Tente novamente.', 'danger');
        redirecionar($_SERVER['HTTP_REFERER'] ?? '../index.php');
    }
}

/**
 * Imprime um botão que envia um mini-formulário POST com token CSRF.
 * Substitui links <a href="acao.php?id=..."> que alteravam dados via GET.
 * $params: array associativo de campos hidden além do csrf_token.
 */
function botao_acao($url, array $params, $rotulo, $classe = 'btn btn-outline btn-sm', $confirmar = null) {
    $onsubmit = $confirmar ? ' onsubmit="return confirm(' . htmlspecialchars(json_encode($confirmar), ENT_QUOTES) . ')"' : '';
    echo '<form action="' . h($url) . '" method="POST" class="inline-form"' . $onsubmit . '>';
    campo_csrf();
    foreach ($params as $nome => $valor) {
        echo '<input type="hidden" name="' . h($nome) . '" value="' . h($valor) . '">';
    }
    echo '<button type="submit" class="' . h($classe) . '">' . h($rotulo) . '</button>';
    echo '</form>';
}
/** Bloqueia o acesso caso o usuário não esteja logado */
function exigir_login() {
    if (!usuario_logado()) {
        flash('Você precisa entrar para acessar esta página.', 'warning');
        redirecionar('login.php');
    }
}

/** Bloqueia o acesso caso o usuário logado não seja do tipo esperado */
function exigir_tipo($tipo) {
    exigir_login();
    if (usuario_atual()['tipo_usuario'] !== $tipo) {
        flash('Você não tem permissão para acessar esta página.', 'danger');
        redirecionar('index.php');
    }
}

/** Formata valores monetários no padrão brasileiro */
function moeda($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

/** Formata datas no padrão brasileiro */
function data_br($data, $comHora = false) {
    if (empty($data)) return '-';
    $ts = strtotime($data);
    return $comHora ? date('d/m/Y H:i', $ts) : date('d/m/Y', $ts);
}

/** Busca o cd_ong (perfil da ONG) a partir do usuário logado */
function ong_do_usuario_logado($pdo) {
    $usuario = usuario_atual();
    $stmt = $pdo->prepare('SELECT * FROM tb_perfil_ong WHERE tb_usuario_cd_usuario = ?');
    $stmt->execute([$usuario['cd_usuario']]);
    return $stmt->fetch();
}

/** Calcula percentual de progresso de uma campanha (0-100) */
function progresso_campanha($arrecadado, $meta) {
    if ($meta <= 0) return 0;
    $p = ($arrecadado / $meta) * 100;
    return min(100, round($p, 1));
}

/** Monta um link do WhatsApp com mensagem pré-preenchida */
function link_whatsapp($telefone, $mensagem) {
    $numero = preg_replace('/\D/', '', (string)$telefone);
    if ($numero === '') return null;
    if (strlen($numero) <= 11) $numero = '55' . $numero; // adiciona DDI Brasil se não informado
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensagem);
}

/** Rótulos legíveis para o tipo de ajuda escolhido pelo doador */
function rotulo_tipo_ajuda($tipo) {
    $rotulos = [
        'dinheiro'     => 'Doação financeira',
        'alimentos'    => 'Doação de alimentos',
        'roupas'       => 'Doação de roupas',
        'materiais'    => 'Materiais diversos',
        'voluntariado' => 'Voluntariado',
        'outros'       => 'Outra forma de ajuda',
    ];
    return $rotulos[$tipo] ?? 'Outra forma de ajuda';
}

/** Rótulos legíveis para o status de acompanhamento do interesse */
function rotulo_status_interesse($status) {
    $rotulos = [
        'novo'        => 'Novo',
        'em_contato'  => 'Em contato',
        'concluido'   => 'Concluído',
        'sem_retorno' => 'Sem retorno',
    ];
    return $rotulos[$status] ?? ucfirst($status);
}

/** Classe do badge de status usado nas telas de interessados */
function badge_status_interesse($status) {
    $classes = [
        'novo'        => 'info',
        'em_contato'  => 'warning',
        'concluido'   => 'success',
        'sem_retorno' => 'danger',
    ];
    return $classes[$status] ?? 'info';
}

/**
 * Valida e salva um upload de imagem (JPG/JPEG/PNG/WEBP) de forma segura:
 * checa extensão E o mime real do conteúdo, limita o tamanho, gera nome
 * aleatório (evita path traversal / sobrescrita) e usa move_uploaded_file.
 *
 * Retorna o nome do arquivo salvo (string) em caso de sucesso.
 * Em caso de erro, retorna null e grava o motivo em $erro (por referência).
 */
function salvar_upload_imagem(array $arquivo, $pastaDestino, $prefixo, &$erro, $tamanhoMaximoMb = 5) {
    $erro = null;

    if (empty($arquivo['name']) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $erro = 'Selecione uma imagem para enviar.';
        return null;
    }
    if (($arquivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $erro = 'Falha no envio da imagem. Tente novamente.';
        return null;
    }
    if (!is_uploaded_file($arquivo['tmp_name'])) {
        $erro = 'Falha no envio da imagem. Tente novamente.';
        return null;
    }

    $tiposPermitidos = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];
    $ext = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $tiposPermitidos)) {
        $erro = 'Formato não permitido. Use JPG, JPEG, PNG ou WebP.';
        return null;
    }

    if ($arquivo['size'] <= 0 || $arquivo['size'] > $tamanhoMaximoMb * 1024 * 1024) {
        $erro = 'A imagem deve ter no máximo ' . $tamanhoMaximoMb . 'MB.';
        return null;
    }

    // valida o conteúdo real do arquivo (não confia na extensão nem no Content-Type do navegador)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $arquivo['tmp_name']);
    finfo_close($finfo);
    if ($mimeReal !== $tiposPermitidos[$ext]) {
        $erro = 'O conteúdo do arquivo não corresponde a uma imagem válida.';
        return null;
    }

    // confirma que o PHP realmente reconhece como imagem válida (evita polyglots)
    if (@getimagesize($arquivo['tmp_name']) === false) {
        $erro = 'Não foi possível processar esta imagem.';
        return null;
    }

    $nomeArquivo = $prefixo . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destino = rtrim($pastaDestino, '/') . '/' . $nomeArquivo;

    if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
        $erro = 'Não foi possível salvar a imagem. Tente novamente.';
        return null;
    }

    return $nomeArquivo;
}

/** Remove um arquivo de imagem previamente enviado (galeria/foto de perfil), se existir */
function remover_arquivo_imagem($pasta, $nomeArquivo) {
    if (!$nomeArquivo) return;
    $caminho = rtrim($pasta, '/') . '/' . basename($nomeArquivo); // basename evita path traversal
    if (is_file($caminho)) {
        @unlink($caminho);
    }
}

/* =====================================================================
 * METAS DE CAMPANHA (tb_meta_campanha)
 * ===================================================================== */

/** Calcula o percentual de progresso (0-100) de uma meta, seja em dinheiro ou quantidade */
function progresso_meta(array $meta) {
    if ($meta['tipo_meta'] === 'dinheiro') {
        $necessario = (float)$meta['valor_necessario'];
        $atual = (float)$meta['valor_atual'];
    } else {
        $necessario = (float)$meta['quantidade_necessaria'];
        $atual = (float)$meta['quantidade_atual'];
    }
    if ($necessario <= 0) return 0;
    return min(100, round(($atual / $necessario) * 100, 1));
}

/** Texto pronto "R$ 6.500,00 / R$ 10.000,00" ou "120 / 200 cestas básicas" para exibir a meta */
function rotulo_progresso_meta(array $meta) {
    if ($meta['tipo_meta'] === 'dinheiro') {
        return moeda($meta['valor_atual']) . ' / ' . moeda($meta['valor_necessario']);
    }
    $unidade = $meta['unidade_meta'] ? ' ' . $meta['unidade_meta'] : '';
    return number_format((float)$meta['quantidade_atual'], 0, ',', '.') . ' / ' .
           number_format((float)$meta['quantidade_necessaria'], 0, ',', '.') . $unidade;
}

/** Busca todas as metas de uma campanha, mais recentes/dinheiro primeiro */
function metas_da_campanha($pdo, $cdCampanha) {
    $stmt = $pdo->prepare(
        "SELECT * FROM tb_meta_campanha WHERE cd_campanha = ?
         ORDER BY FIELD(tipo_meta,'dinheiro','quantidade'), cd_meta"
    );
    $stmt->execute([$cdCampanha]);
    return $stmt->fetchAll();
}

/**
 * Mantém tb_campanha.meta/arrecadado sincronizados com a meta do tipo
 * "dinheiro" da campanha (usado pelas telas de listagem que ainda
 * mostram um único valor arrecadado/meta por campanha).
 */
function sincronizar_meta_financeira_campanha($pdo, $cdCampanha) {
    $stmt = $pdo->prepare("SELECT valor_necessario, valor_atual FROM tb_meta_campanha WHERE cd_campanha = ? AND tipo_meta = 'dinheiro' LIMIT 1");
    $stmt->execute([$cdCampanha]);
    $metaDinheiro = $stmt->fetch();
    if ($metaDinheiro) {
        $stmt = $pdo->prepare('UPDATE tb_campanha SET meta = ?, arrecadado = ? WHERE cd_campanha = ?');
        $stmt->execute([$metaDinheiro['valor_necessario'], $metaDinheiro['valor_atual'], $cdCampanha]);
    }
}

/** Rótulos legíveis para as unidades de meta mais comuns (sugestão para o formulário) */
function unidades_meta_sugeridas() {
    return ['cestas básicas', 'cobertores', 'caixas de leite', 'kg', 'litros', 'unidades', 'peças de roupa'];
}

/* =====================================================================
 * CONTATOS DO DOADOR (tb_contato_doador)
 * ===================================================================== */

/** Rótulos legíveis para os tipos de contato do doador */
function rotulo_tipo_contato($tipo) {
    $rotulos = [
        'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook',
        'email' => 'E-mail', 'telegram' => 'Telegram', 'site' => 'Site', 'linkedin' => 'LinkedIn', 'outro' => 'Outro contato',
    ];
    return $rotulos[$tipo] ?? ucfirst($tipo);
}

/** Busca os contatos adicionais cadastrados por um doador, indexados pelo tipo */
function contatos_do_doador($pdo, $cdUsuario) {
    $stmt = $pdo->prepare('SELECT * FROM tb_contato_doador WHERE cd_usuario = ?');
    $stmt->execute([$cdUsuario]);
    $contatos = [];
    foreach ($stmt->fetchAll() as $c) {
        $contatos[$c['tipo_contato']] = $c['valor_contato'];
    }
    return $contatos;
}

/** Monta a URL clicável apropriada para um tipo de contato do doador */
function link_contato_doador($tipo, $valor) {
    switch ($tipo) {
        case 'whatsapp':
            $numero = preg_replace('/\D/', '', $valor);
            if ($numero === '') return null;
            if (strlen($numero) <= 11) $numero = '55' . $numero;
            return 'https://wa.me/' . $numero;
        case 'email':
            return 'mailto:' . $valor;
        case 'instagram':
            return 'https://instagram.com/' . ltrim($valor, '@');
        case 'telegram':
            return 'https://t.me/' . ltrim($valor, '@');
        case 'facebook':
        case 'linkedin':
        case 'site':
            return preg_match('#^https?://#i', $valor) ? $valor : 'https://' . $valor;
        default:
            return null;
    }
}

/* =====================================================================
 * COMENTÁRIOS NOS PERFIS DAS ONGs (tb_comentario_ong)
 * ===================================================================== */

/** Busca os comentários de uma ONG com dados de autor, mais recentes primeiro */
function comentarios_da_ong($pdo, $cdOng) {
    $stmt = $pdo->prepare(
        "SELECT cm.*, u.nm_usuario, u.caminho_foto_perfil
         FROM tb_comentario_ong cm
         JOIN tb_usuario u ON u.cd_usuario = cm.cd_usuario
         WHERE cm.cd_ong = ? ORDER BY cm.dt_criacao DESC"
    );
    $stmt->execute([$cdOng]);
    return $stmt->fetchAll();
}
