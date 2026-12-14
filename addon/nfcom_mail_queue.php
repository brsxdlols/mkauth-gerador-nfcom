<?php
require_once __DIR__.'/nfcom_mail_service.php';
function bf_nfcom_queue_enabled(){return is_file(bf_nfcom_mail_dir().'/queue-enabled');}
function bf_nfcom_queue_path($id){if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id))throw new RuntimeException('Identificador invalido.');return bf_nfcom_mail_dir().'/queue/'.$id.'.json';}
function bf_nfcom_queue_write($path,$job){
    $temp=tempnam(dirname($path),'.job-');if($temp===false)throw new RuntimeException('Nao foi possivel registrar o processamento.');
    try{chmod($temp,0600);if(file_put_contents($temp,json_encode($job,JSON_UNESCAPED_UNICODE))===false||!rename($temp,$path))throw new RuntimeException('Falha ao registrar o processamento.');}finally{if(is_file($temp))unlink($temp);}
}
function bf_nfcom_queue_submit($type,$payload,$operator,$id){
    if(!in_array($type,array('probe','test','send'),true))throw new RuntimeException('Operacao invalida.');
    $path=bf_nfcom_queue_path($id);
    if(is_file($path)){$old=bf_nfcom_queue_get($id,$operator);if(($old['type'] ?? '')!==$type)throw new RuntimeException('Solicitacao indisponivel.');return array('queued'=>true,'job_id'=>$id);}
    $lock=@fopen($path.'.lock','c');if(!$lock)throw new RuntimeException('Sem acesso de escrita ao controle de envio. Atualize o instalador.');
    if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Solicitacao ja esta sendo registrada.');}
    try{
        if(is_file($path)){$old=json_decode(file_get_contents($path),true);if(($old['operator'] ?? '')!==$operator||($old['type'] ?? '')!==$type)throw new RuntimeException('Solicitacao indisponivel.');return array('queued'=>true,'job_id'=>$id);}
        bf_nfcom_queue_write($path,array('id'=>$id,'operator'=>$operator,'type'=>$type,'created_at'=>time(),'status'=>'queued','payload'=>$payload));
        return array('queued'=>true,'job_id'=>$id);
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function bf_nfcom_queue_get($id,$operator){
    $path=bf_nfcom_queue_path($id);if(!is_file($path)||filesize($path)>100000)throw new RuntimeException('Processamento nao encontrado.');
    $job=json_decode(file_get_contents($path),true);if(!is_array($job)||($job['operator'] ?? '')!==$operator)throw new RuntimeException('Processamento indisponivel.');return $job;
}
