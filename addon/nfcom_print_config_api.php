<?php
$admin=dirname(__DIR__,2);require_once dirname($admin).'/include/configure.php';require_once dirname($admin).'/include/conexao.php';require $admin.'/sessao_admin.hhvm';require_once __DIR__.'/nfcom_print_config.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function bf_print_reply($status,$data){http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
try{
    $operator=$_SESSION['MKA_Usuario'] ?? $_SESSION['MM_Usuario'] ?? '';
    if($operator===''||!MKAC_PERMISSAO::FKTMUKMKMMHMMMAKTAMMUAMKHKAAMKMKU($operator,'perm_config'))bf_print_reply(403,array('error'=>'Permissao nativa de configuracao necessaria.'));
    if(empty($_SESSION['bf_nfcom_print_csrf']))$_SESSION['bf_nfcom_print_csrf']=bin2hex(random_bytes(32));
    if($_SERVER['REQUEST_METHOD']==='GET')bf_print_reply(200,array('layout'=>bf_nfcom_print_layout_current(),'csrf'=>$_SESSION['bf_nfcom_print_csrf']));
    if($_SERVER['REQUEST_METHOD']!=='POST')bf_print_reply(405,array('error'=>'Metodo nao permitido.'));
    $raw=file_get_contents('php://input',false,null,0,4097);if(strlen($raw)>4096)throw new RuntimeException('Solicitacao muito grande.');$data=json_decode($raw,true);
    if(!is_array($data)||!isset($data['csrf'])||!is_string($data['csrf'])||!hash_equals($_SESSION['bf_nfcom_print_csrf'],$data['csrf']))bf_print_reply(403,array('error'=>'Sessao expirada. Atualize a pagina.'));
    bf_print_reply(200,array('layout'=>bf_nfcom_print_layout_save($data['layout'] ?? null),'message'=>'Modelo do addon salvo. A impressao nativa do MK-Auth permanece com sua configuracao original.'));
}catch(Throwable $e){bf_print_reply(422,array('error'=>$e->getMessage()));}
