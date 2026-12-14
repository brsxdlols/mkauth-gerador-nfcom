<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__,3);require $root.'/include/configure.php';require $root.'/include/conexao.php';
require __DIR__.'/nfcom_mail_queue.php';require __DIR__.'/nfcom_smtp_probe.php';
if(!$LOADMYSQL->set_charset('utf8mb4'))exit(1);
$global=fopen(bf_nfcom_mail_dir().'/worker.lock','c');if(!$global||!flock($global,LOCK_EX|LOCK_NB))exit;
try{
 $until=in_array('--watch',$argv,true)?time()+55:0;
 do{
 $processed=0;foreach(glob(bf_nfcom_mail_dir().'/queue/*.json') as $path){
  $lock=fopen($path.'.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);continue;}
  try{
   $job=json_decode(file_get_contents($path),true);if(!is_array($job)||($job['status'] ?? '')!=='queued')continue;
   if(++$processed>20)break;
   $job['status']='processing';bf_nfcom_queue_write($path,$job);
   try{
    if(($job['created_at'] ?? 0)<time()-900)throw new RuntimeException('Solicitacao expirada. Nenhuma nova tentativa foi feita.');
    $permission=$job['type']==='probe'?'perm_config':'perm_mensagem';
    $q=$LOADMYSQL->prepare("SELECT login FROM sis_acesso WHERE login=? AND ativo='sim' LIMIT 1");$q->bind_param('s',$job['operator']);$q->execute();
    if(!$q->get_result()->fetch_assoc()||!bf_nfcom_native_permission($job['operator'],$permission))throw new RuntimeException('Permissao administrativa indisponivel.');
    $p=$job['payload'];
    if($job['type']==='probe'){
     if($p['profile_hash']!==hash('sha256',json_encode(bf_nfcom_smtp_probe_profile())))throw new RuntimeException('Configuracao alterada. Grave e valide novamente.');
     $result=bf_nfcom_smtp_probe(bf_nfcom_smtp_probe_profile());$ok=true;
    }elseif($job['type']==='test'){
     $result=bf_nfcom_mail_send_test($p['recipient'],$p['sender'],$job['id'],$job['operator'],$p['include_logo']);$ok=$result['status']==='accepted_by_smtp';
    }elseif($job['type']==='send'){
     $result=bf_nfcom_mail_deliver($LOADMYSQL,$p,$job['id'],$job['operator']);$ok=$result['status']==='accepted_by_smtp';
    }else throw new RuntimeException('Operacao desconhecida.');
    $job['response']=array('result'=>$result);$job['ok']=$ok;
   }catch(Throwable $e){$job['response']=array('error'=>$e->getMessage());$job['ok']=false;}
   unset($job['payload']);$job['status']='done';$job['finished_at']=time();bf_nfcom_queue_write($path,$job);
  }finally{flock($lock,LOCK_UN);fclose($lock);}
 }
 if($until&&time()<$until)sleep(2);
 }while($until&&time()<$until);
}finally{flock($global,LOCK_UN);fclose($global);}
