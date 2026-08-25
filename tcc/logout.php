<?php
require_once __DIR__ . '/includes/functions.php';
session_unset();
session_destroy();
session_start();
flash('Você saiu da sua conta.', 'success');
redirecionar('index.php');
