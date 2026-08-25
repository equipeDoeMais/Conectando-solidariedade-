<?php
/**
 * Conexão com o banco de dados (PDO / MySQL)
 * Ajuste as credenciais abaixo conforme o seu ambiente (XAMPP, WAMP, servidor, etc.)
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'conectando');
define('DB_USER', 'root');
define('DB_PASS', '');

// Nunca exibir erros técnicos (mensagens de PDO, stack traces, caminhos de arquivo)
// diretamente para o usuário. Eles são registrados no log do servidor.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

/** Mostra uma página amigável e encerra a execução, registrando o erro real no log */
function erro_fatal_amigavel($mensagemLog) {
    error_log('[Conectando Solidariedade] ' . $mensagemLog);
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Ops!</title></head>
    <body style="font-family:sans-serif;text-align:center;padding:60px 20px;color:#444;">
        <h2>Não foi possível concluir esta ação.</h2>
        <p>Tente novamente em alguns instantes. Se o problema continuar, entre em contato com o suporte.</p>
        <a href="/">Voltar ao início</a>
    </body></html>';
    exit;
}

set_exception_handler(function ($e) {
    erro_fatal_amigavel($e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
});

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    erro_fatal_amigavel('Falha na conexão com o banco: ' . $e->getMessage());
}
