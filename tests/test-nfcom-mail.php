<?php
require __DIR__ . '/test-nfcom-xml.php';
define('BF_NFCOM_MAIL_TEST_DIR',sys_get_temp_dir() . '/bf-nfcom-mail-unit-' . bin2hex(random_bytes(8)));
mkdir(BF_NFCOM_MAIL_TEST_DIR,0700);mkdir(BF_NFCOM_MAIL_TEST_DIR . '/receipts',0700);
require __DIR__ . '/../addon/nfcom_mail_service.php';
check(bf_nfcom_mail_client_value('mutt')==='Mutt' && bf_nfcom_mail_client_value('php')==='PHPMailer','Cliente selecionado');
foreach(array('desativado','sendemail','') as $value){$failed=false;try{bf_nfcom_mail_client_value($value);}catch(RuntimeException $e){$failed=true;}check($failed,'Sem fallback de transporte');}
foreach(array('Mutt','PHPMailer') as $transport){$message=bf_nfcom_mail_test_message(array('name'=>'Provedor','transport'=>$transport));check(strpos($message['subject'],'via '.$transport)!==false&&strpos($message['body'],'Enviado via '.$transport.'.')!==false,'Transporte explicito no email de teste');}
$bundle=array('record'=>$r,'xml'=>$xml,'customer_name'=>'NOME DO CADASTRO','customer_email'=>'cliente@example.com');
$template=bf_nfcom_mail_defaults();
foreach(array('both','pdf','xml') as $format) {
    $plan=bf_nfcom_mail_plan($bundle,'destino@example.com',$format,$template);
    check(strpos($plan['body'],'NOME DO CADASTRO')!==false,'Nome do cadastro na mensagem');
    check(strpos($plan['body'],'11/2026')!==false && strpos($plan['body'],'R$ 80,00')!==false,'Dados fiscais do XML');
    check(strpos($plan['subject'],'123')!==false && stripos($plan['body'],'teste')===false,'Modelo normal sem texto de teste');
    check(!preg_match('/\{[a-z_]+\}/',$plan['body']),'Variaveis resolvidas');
}
foreach(array("a@example.com\r\nBcc:outro@example.com",'a@example.com,b@example.com','sem-email') as $to) {
    $failed=false;try{bf_nfcom_mail_plan($bundle,$to,'pdf',$template);}catch(RuntimeException $e){$failed=true;}check($failed,'Destinatario invalido rejeitado');
}
check(bf_nfcom_mail_extra_recipients('a@example.com',array('b@example.com','B@example.com','a@example.com'))===array('b@example.com'),'Deduplicacao de destinatarios');
foreach(array(array('sem-email'),array("a@example.com\r\nBcc:x@example.com"),array_fill(0,11,'b@example.com')) as $extra){$failed=false;try{bf_nfcom_mail_extra_recipients('a@example.com',$extra);}catch(RuntimeException $e){$failed=true;}check($failed,'Adicionais invalidos rejeitados');}
$failed=false;try{bf_nfcom_mail_validate_template(array('subject'=>'NF {senha}','body'=>'mensagem'));}catch(RuntimeException $e){$failed=true;}check($failed,'Variavel desconhecida rejeitada');
$failed=false;try{bf_nfcom_mail_validate_template(array('subject'=>"a\nb",'body'=>'mensagem'));}catch(RuntimeException $e){$failed=true;}check($failed,'Injecao de cabecalho rejeitada');
bf_nfcom_mail_save_template($template);check(bf_nfcom_mail_template()===$template,'Modelo persistido');
$changed=$template;$changed['body']='Ola {nome_cliente}, NFCom {numero}.';bf_nfcom_mail_save_template($changed);
check(bf_nfcom_mail_template()===$changed && count(glob(BF_NFCOM_MAIL_TEST_DIR.'/template.backup-*'))===1,'Edicao com backup do modelo');
check((fileperms(BF_NFCOM_MAIL_TEST_DIR.'/template.json') & 0777)===0600,'Configuracao privada');
$id=str_repeat('a',48);$receipt=array('status'=>'accepted_by_smtp','recipient'=>'destino@example.com');
file_put_contents(BF_NFCOM_MAIL_TEST_DIR.'/receipts/'.$id.'.json',json_encode($receipt));
check(bf_nfcom_mail_deliver(null,array(),$id,'unit-fixture')===$receipt,'Repeticao retorna comprovante sem nova conexao SMTP');
$receipt['status']='sending';file_put_contents(BF_NFCOM_MAIL_TEST_DIR.'/receipts/'.$id.'.json',json_encode($receipt));
check(bf_nfcom_mail_deliver(null,array(),$id,'unit-fixture')===$receipt,'Envio incerto nao dispara nova mensagem');
$testId=str_repeat('b',48);$testReceipt=array('status'=>'accepted_by_smtp','type'=>'smtp_test','recipient'=>'destino@example.com');
file_put_contents(BF_NFCOM_MAIL_TEST_DIR.'/receipts/'.$testId.'.json',json_encode($testReceipt));
check(bf_nfcom_mail_send_test('destino@example.com',array(),$testId,'unit-fixture')===$testReceipt,'Teste repetido nao envia novamente');
define('DIR2MKFILES',BF_NFCOM_MAIL_TEST_DIR.'/logo-fixture');mkdir(DIR2MKFILES,0700);
file_put_contents(DIR2MKFILES.'/logo.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII='));
class BFTestMuttBody {
    public $bf_transport='Mutt';public $Body='';public $AltBody='';public $html=null;public $attachments=array();
    public function isHTML($value){$this->html=$value;}
    public function addAttachment($file,$name,$encoding,$mime){$this->attachments[]=$name;}
}
$mail=new BFTestMuttBody();$plain="Ola, cliente!\nMensagem com logo em anexo.";bf_nfcom_mail_body($mail,$plain,true);
check($mail->html===false&&$mail->Body===$plain&&$mail->AltBody===''&&count($mail->attachments)===1,'Mutt com logo mantem texto simples, sem HTML literal');
$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BF_NFCOM_MAIL_TEST_DIR,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
foreach($iterator as $file){if($file->isDir())rmdir($file->getPathname());else unlink($file->getPathname());}rmdir(BF_NFCOM_MAIL_TEST_DIR);
echo "OK: modalidades, nome cadastral, variaveis, validacao de destino, configuracao privada, backup e protecao contra duplicidade.\n";
