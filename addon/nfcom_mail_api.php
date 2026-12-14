<?php
$admin=dirname(__DIR__,2);
require_once dirname($admin) . '/include/configure.php';
require_once dirname($admin) . '/include/conexao.php';
require $admin . '/sessao_admin.hhvm';
require_once __DIR__ . '/nfcom_mail_service.php';
require_once __DIR__ . '/nfcom_mail_queue.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function bf_mail_reply($status,$data) { http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit; }
try {
    $operator=$_SESSION['MKA_Usuario'] ?? $_SESSION['MM_Usuario'] ?? '';
    $perm=function($name) use($operator) { return bf_nfcom_native_permission($operator,$name); };
    if (!$perm('perm_mensagem') && !$perm('perm_config')) bf_mail_reply(403,array('error'=>'Seu usuario nao possui permissao nativa.'));
    if (!$LOADMYSQL->set_charset('utf8mb4')) throw new RuntimeException('Conexao de dados indisponivel.');
    if (empty($_SESSION['bf_nfcom_mail_csrf'])) $_SESSION['bf_nfcom_mail_csrf']=bin2hex(random_bytes(32));
    if($_SERVER['REQUEST_METHOD']==='GET'&&($_GET['scope'] ?? '')==='job'){
        $job=bf_nfcom_queue_get($_GET['id'] ?? '',$operator);
        if(!$perm($job['type']==='probe'?'perm_config':'perm_mensagem'))bf_mail_reply(403,array('error'=>'Permissao administrativa indisponivel.'));
        if($job['status']==='done')bf_mail_reply(200,array('ready'=>true,'ok'=>$job['ok'],'response'=>$job['response']));
        bf_mail_reply(200,array('ready'=>false,'status'=>$job['status']));
    }
    if($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['scope'] ?? '')==='smtp_configuration'){
        if(!$perm('perm_config'))bf_mail_reply(403,array('error'=>'Permissao de configuracao necessaria.'));
        bf_mail_reply(200,array('csrf'=>$_SESSION['bf_nfcom_mail_csrf']));
    }
    if($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['scope'] ?? '')==='template_configuration'){
        bf_mail_reply(200,array('csrf'=>$_SESSION['bf_nfcom_mail_csrf'],'logo_available'=>bf_nfcom_mail_logo()!==null,'template'=>bf_nfcom_mail_template(),'defaults'=>bf_nfcom_mail_defaults(),'can_configure'=>(bool)$perm('perm_config')));
    }
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        $sender=bf_nfcom_mail_sender();$testId=bin2hex(random_bytes(24));
        $tests=$_SESSION['bf_nfcom_mail_tests'] ?? array();
        foreach($tests as $key=>$test)if($test['expires']<time())unset($tests[$key]);
        while(count($tests)>=20)array_shift($tests);
        $tests[$testId]=array('sender'=>$sender,'expires'=>time()+900);$_SESSION['bf_nfcom_mail_tests']=$tests;
        bf_mail_reply(200,array('csrf'=>$_SESSION['bf_nfcom_mail_csrf'],'sender'=>$sender,'test_id'=>$testId,'logo_available'=>bf_nfcom_mail_logo()!==null,'template'=>bf_nfcom_mail_template(),'defaults'=>bf_nfcom_mail_defaults(),'can_configure'=>(bool)$perm('perm_config')));
    }
    if ($_SERVER['REQUEST_METHOD']!=='POST') bf_mail_reply(405,array('error'=>'Metodo nao permitido.'));
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>40000) bf_mail_reply(413,array('error'=>'Requisicao muito grande.'));
    $raw=file_get_contents('php://input',false,null,0,40001);
    if (strlen($raw)>40000) bf_mail_reply(413,array('error'=>'Requisicao muito grande.'));
    $data=json_decode($raw,true);
    if (!is_array($data) || !isset($data['csrf']) || !is_string($data['csrf']) || !hash_equals($_SESSION['bf_nfcom_mail_csrf'],$data['csrf'])) bf_mail_reply(403,array('error'=>'Sessao expirada. Reabra o envio.'));
    $action=$data['action'] ?? '';
    if($action==='confirm_smtp_saved'){
        if(!$perm('perm_config'))bf_mail_reply(403,array('error'=>'Seu usuario nao possui permissao nativa de configuracao.'));
        require_once __DIR__.'/nfcom_smtp_probe.php';bf_nfcom_smtp_verify_saved($data['expected'] ?? null);
        if(bf_nfcom_mail_option('client_smtp')==='desativado')bf_mail_reply(200,array('confirmed'=>true,'enabled'=>false,'message'=>'Configuracao salva com envio desativado. Nenhum teste foi enviado.'));
        $sender=bf_nfcom_mail_sender();$testId=bin2hex(random_bytes(24));$tests=$_SESSION['bf_nfcom_mail_tests'] ?? array();
        foreach($tests as $key=>$test)if($test['expires']<time())unset($tests[$key]);while(count($tests)>=20)array_shift($tests);
        $tests[$testId]=array('sender'=>$sender,'expires'=>time()+900);$_SESSION['bf_nfcom_mail_tests']=$tests;
        bf_mail_reply(200,array('confirmed'=>true,'enabled'=>true,'sender'=>$sender,'test_id'=>$testId,'can_test'=>(bool)$perm('perm_mensagem')));
    }
    if($action==='probe_smtp'){
        if(!$perm('perm_config'))bf_mail_reply(403,array('error'=>'Seu usuario nao possui permissao nativa de configuracao.'));
        require_once __DIR__.'/nfcom_smtp_probe.php';
        bf_nfcom_smtp_verify_saved($data['expected'] ?? null);
        if(($_SESSION['bf_nfcom_probe_at'] ?? 0)>time()-10)throw new RuntimeException('Aguarde alguns segundos antes de validar novamente.');
        $_SESSION['bf_nfcom_probe_at']=time();$disabled=bf_nfcom_mail_option('client_smtp')==='desativado';
        if($disabled)bf_mail_reply(200,array('result'=>array('ok'=>false,'disabled'=>true,'stages'=>array(),'message'=>'Configuracao salva com envio desativado. Nenhuma conexao foi realizada.')));
        $profile=bf_nfcom_smtp_probe_profile();session_write_close();
        if(bf_nfcom_queue_enabled())bf_mail_reply(202,bf_nfcom_queue_submit('probe',array('profile_hash'=>hash('sha256',json_encode($profile))),$operator,bin2hex(random_bytes(24))));
        $result=bf_nfcom_smtp_probe($profile);bf_mail_reply(200,array('result'=>$result));
    }
    if(in_array($action,array('test_smtp','preview','send'),true)&&!$perm('perm_mensagem'))bf_mail_reply(403,array('error'=>'Seu usuario nao possui permissao nativa de mensagens.'));
    if ($action==='test_smtp') {
        $id=$data['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{48}$/D',$id) || !isset($_SESSION['bf_nfcom_mail_tests'][$id]) || $_SESSION['bf_nfcom_mail_tests'][$id]['expires']<time()) throw new RuntimeException('Teste expirado. Reabra a configuracao.');
        $sender=$_SESSION['bf_nfcom_mail_tests'][$id]['sender'];session_write_close();
        if (isset($data['include_logo']) && !is_bool($data['include_logo'])) throw new RuntimeException('Opcao de logo invalida.');
        if(bf_nfcom_queue_enabled()){
            $recipient=$data['recipient'] ?? '';if(!is_string($recipient)||!filter_var($recipient,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n,;]/',$recipient))throw new RuntimeException('Destinatario de teste invalido.');
            bf_mail_reply(202,bf_nfcom_queue_submit('test',array('recipient'=>$recipient,'sender'=>$sender,'include_logo'=>$data['include_logo'] ?? false),$operator,$id));
        }
        $result=bf_nfcom_mail_send_test($data['recipient'] ?? '',$sender,$id,$operator,$data['include_logo'] ?? false);
        bf_mail_reply($result['status']==='accepted_by_smtp'?200:502,array('result'=>$result));
    }
    if ($action==='save_template') {
        if (!$perm('perm_config')) bf_mail_reply(403,array('error'=>'Seu usuario nao possui permissao nativa de configuracao.'));
        $template=bf_nfcom_mail_save_template($data['template'] ?? null);
        bf_mail_reply(200,array('template'=>$template,'message'=>'Modelo de envio salvo.'));
    }
    if ($action==='preview') {
        $bundle=bf_nfcom_bundle($LOADMYSQL,$data['uuid'] ?? '');
        $recipient=array_key_exists('recipient',$data) ? $data['recipient'] : trim($bundle['customer_email']);
        // An invalid/missing cadastro address remains visible; nothing is sent until corrected.
        if (!is_string($recipient)) throw new RuntimeException('Destinatario invalido.');
        $valid=filter_var($recipient,FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n,;]/',$recipient);
        $template=$data['template'] ?? bf_nfcom_mail_template();$format=$data['format'] ?? 'both';
        $plan=bf_nfcom_mail_plan($bundle,$valid?$recipient:'preview@example.invalid',$format,$template,$data['additional_recipients'] ?? array());
        $plan['recipient']=$recipient;$plan['sender']=bf_nfcom_mail_sender();
        $id=null;
        if ($valid) {
            $plans=$_SESSION['bf_nfcom_mail_plans'] ?? array();
            foreach ($plans as $key=>$saved) if (($saved['expires'] ?? 0)<time()) unset($plans[$key]);
            while(count($plans)>=100) array_shift($plans);
            $id=bin2hex(random_bytes(24));$plan['uuid']=$data['uuid'];$plan['expires']=time()+900;
            $plans[$id]=$plan;$_SESSION['bf_nfcom_mail_plans']=$plans;
        }
        unset($plan['key'],$plan['uuid'],$plan['expires']);
        bf_mail_reply(200,array('id'=>$id,'valid_recipient'=>(bool)$valid,'preview'=>$plan,'registered_email'=>$bundle['customer_email'],'customer_edit_url'=>!empty($bundle['customer_uuid'])?'/admin/cliente_alt.hhvm?uuid='.rawurlencode($bundle['customer_uuid']):null));
    }
    if ($action==='send') {
        $id=$data['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{48}$/D',$id) || !isset($_SESSION['bf_nfcom_mail_plans'][$id])) throw new RuntimeException('Previa de envio invalida. Abra o modal novamente.');
        $plan=$_SESSION['bf_nfcom_mail_plans'][$id];
        session_write_close();
        if(bf_nfcom_queue_enabled())bf_mail_reply(202,bf_nfcom_queue_submit('send',$plan,$operator,$id));
        $result=bf_nfcom_mail_deliver($LOADMYSQL,$plan,$id,$operator);
        bf_mail_reply($result['status']==='accepted_by_smtp'?200:502,array('result'=>$result));
    }
    bf_mail_reply(400,array('error'=>'Acao invalida.'));
} catch(Throwable $e) {
    bf_mail_reply(422,array('error'=>$e->getMessage()));
}
