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
<style>body{margin:0;background:#f4f7fa;font:15px Arial;color:#243247}main{max-width:760px;margin:24px auto;padding:20px;box-sizing:border-box;background:white;border:1px solid #dce4ed;border-radius:10px}a{color:#1469ab}button,select,input{font:inherit}button:disabled{opacity:.5}@media(max-width:600px){main{margin:12px;padding:16px}}</style>
</head><body><main><a href="nfcom_concluidas.hhvm">&larr; Voltar às NFCom concluídas</a><div id="bf-nfcom-print-mount"></div></main><script src="nfcom_print_config.js?v=2.1.0" defer></script></body></html>
