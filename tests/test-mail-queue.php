<?php
define('BF_NFCOM_MAIL_TEST_DIR',sys_get_temp_dir().'/bf-mail-queue-test-'.bin2hex(random_bytes(8)));
require __DIR__.'/../addon/nfcom_mail_queue.php';
mkdir(BF_NFCOM_MAIL_TEST_DIR,0700);mkdir(BF_NFCOM_MAIL_TEST_DIR.'/queue',0700);
$id=str_repeat('a',48);$first=bf_nfcom_queue_submit('test',array('recipient'=>'fixture@example.invalid'),'fixture-operator',$id);
$path=bf_nfcom_queue_path($id);$original=file_get_contents($path);
bf_nfcom_queue_submit('test',array('recipient'=>'changed@example.invalid'),'fixture-operator',$id);
$busy=fopen($path.'.lock','c');flock($busy,LOCK_EX);
bf_nfcom_queue_submit('test',array('recipient'=>'changed@example.invalid'),'fixture-operator',$id);
flock($busy,LOCK_UN);fclose($busy);
if(file_get_contents($path)!==$original)throw new Exception('Repeated submission changed job');
if((fileperms($path)&0777)!==0600)throw new Exception('Queue file not private');
if(bf_nfcom_queue_get($id,'fixture-operator')['status']!=='queued')throw new Exception('Job lost');
try{bf_nfcom_queue_get($id,'other-user');throw new Exception('Foreign job exposed');}catch(RuntimeException $expected){}
try{bf_nfcom_queue_path('../invalid');throw new Exception('Invalid identifier accepted');}catch(RuntimeException $expected){}
foreach(glob(BF_NFCOM_MAIL_TEST_DIR.'/queue/*') as $file)unlink($file);rmdir(BF_NFCOM_MAIL_TEST_DIR.'/queue');rmdir(BF_NFCOM_MAIL_TEST_DIR);
echo "OK: fila privada, duplicidade idempotente, isolamento por operador e identificadores validados.\n";
