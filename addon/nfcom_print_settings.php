<?php
$admin=dirname(__DIR__,2);
require_once dirname($admin).'/include/configure.php';
require_once dirname($admin).'/include/conexao.php';
require $admin.'/sessao_admin.hhvm';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Modelo DANFE-COM</title>
<link rel="stylesheet" href="nfcom_workspace.css?v=2.2.0">
</head><body class="vps-standalone<?=($_GET['embedded'] ?? '')==='1'?' vps-embedded':''?>"><main class="vps-settings-shell"><a class="vps-settings-back" href="nfcom_concluidas.hhvm">&larr; Voltar às NFCom concluídas</a><div id="bf-nfcom-print-mount"></div></main><script src="nfcom_workspace.js?v=2.2.0" defer></script><script src="nfcom_print_config.js?v=2.2.0" defer></script></body></html>
