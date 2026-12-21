<?php
$admin=dirname(__DIR__,2);require_once dirname($admin).'/include/configure.php';require_once dirname($admin).'/include/conexao.php';require $admin.'/sessao_admin.hhvm';require_once __DIR__.'/nfcom_document_service.php';
require_once __DIR__.'/nfcom_native_api.php';
require_once __DIR__.'/nfcom_document_view.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function bf_print_reply($status,$data){http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
try{
    $operator=$_SESSION['MKA_Usuario'] ?? $_SESSION['MM_Usuario'] ?? '';
    if($operator===''||!bf_nfcom_native_permission($operator,'perm_config'))bf_print_reply(403,array('error'=>'Permissao nativa de configuracao necessaria.'));
    if(empty($_SESSION['bf_nfcom_print_csrf']))$_SESSION['bf_nfcom_print_csrf']=bin2hex(random_bytes(32));
    if($_SERVER['REQUEST_METHOD']==='GET')bf_print_reply(200,array('layout'=>bf_nfcom_print_layout_current(),'csrf'=>$_SESSION['bf_nfcom_print_csrf']));
    if($_SERVER['REQUEST_METHOD']!=='POST')bf_print_reply(405,array('error'=>'Metodo nao permitido.'));
    if(stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/x-www-form-urlencoded')===0){$data=$_POST;}else{$raw=file_get_contents('php://input',false,null,0,4097);if(strlen($raw)>4096)throw new RuntimeException('Solicitacao muito grande.');$data=json_decode($raw,true);}
    if(!is_array($data)||!isset($data['csrf'])||!is_string($data['csrf'])||!hash_equals($_SESSION['bf_nfcom_print_csrf'],$data['csrf']))bf_print_reply(403,array('error'=>'Sessao expirada. Atualize a pagina.'));
    if(($data['action'] ?? '')==='preview'){
        $layout=bf_nfcom_print_layout_validate($data['layout'] ?? null);
        $number=$data['number'] ?? '';if(!is_string($number)||!preg_match('/^\d{0,12}$/D',$number))throw new RuntimeException('Informe somente o numero da NFCom.');
        if($number!==''){$q=$LOADMYSQL->prepare("SELECT uuid_nfcom FROM sis_nfcom WHERE numero=? AND status='CONCLUIDO' ORDER BY numero DESC LIMIT 1");$q->bind_param('s',$number);$q->execute();$row=$q->get_result()->fetch_assoc();}
        else{$row=$LOADMYSQL->query("SELECT uuid_nfcom FROM sis_nfcom WHERE status='CONCLUIDO' ORDER BY numero DESC LIMIT 1")->fetch_assoc();}
        if(!$row)throw new RuntimeException('Nenhuma NFCom concluida encontrada para a previa.');
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $bundle=bf_nfcom_bundle($LOADMYSQL,$row['uuid_nfcom']);$work=bf_nfcom_workdir();
        try{
            if(($data['view'] ?? '')==='html' && ($data['print'] ?? '')!=='1'){
                header('Content-Type: text/html; charset=UTF-8');header('X-Frame-Options: SAMEORIGIN');
                echo bf_nfcom_document_view(bf_nfcom_html(array($bundle['record']),$work,$layout),($data['embedded'] ?? '')==='1',($data['print'] ?? '')==='1');
            }else{
                $pdf=bf_nfcom_pdf_file(array($bundle['record']),$work,$layout);header('Content-Type: application/pdf');header('X-Frame-Options: SAMEORIGIN');header('Content-Disposition: '.(($data['download'] ?? '')==='1'?'attachment':'inline').'; filename="PREVIA-DANFE-COM-'.$bundle['record']['NUMERO'].'.pdf"');readfile($pdf);
            }
        }finally{bf_nfcom_clean_workdir($work);}
        exit;
    }
    bf_print_reply(200,array('layout'=>bf_nfcom_print_layout_save($data['layout'] ?? null),'message'=>'Modelo do addon salvo. A impressao nativa do MK-Auth permanece com sua configuracao original.'));
}catch(Throwable $e){bf_print_reply(422,array('error'=>$e->getMessage()));}
