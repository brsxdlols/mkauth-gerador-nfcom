<?php
require_once __DIR__ . '/nfcom_document_service.php';
require_once __DIR__.'/nfcom_native_api.php';
function bf_nfcom_mail_dir() { return defined('BF_NFCOM_MAIL_TEST_DIR') && PHP_SAPI === 'cli' ? BF_NFCOM_MAIL_TEST_DIR : '/var/lib/mkauth-nfcom-mail'; }
function bf_nfcom_mail_defaults() {
    return array('subject'=>'NFCom {numero} - {nome_provedor}', 'body'=>"Ol\u{00e1}, {nome_cliente}!\n\nSegue {documentos} da NFCom {numero}, gerado a partir do XML autorizado.\nCompet\u{00ea}ncia fiscal: {competencia}. Valor total: {valor_total}.\n\nAtenciosamente,\n{nome_provedor}", 'include_logo'=>true);
}
function bf_nfcom_mail_variables($bundle, $format) {
    $r = $bundle['record'];
    return array('nome_cliente'=>$bundle['customer_name'] !== '' ? $bundle['customer_name'] : ($r['CLIENTE_NOME'] ?? ''), 'numero'=>$r['NUMERO'], 'serie'=>$r['SERIE'], 'competencia'=>$r['REF'] ?? '', 'valor_total'=>$r['VTOTAL'] ?? '', 'vencimento'=>$r['VENCIMENTO'] ?? '', 'nome_provedor'=>$r['PROVEDORNOME'] ?? $r['PROVEDORRAZAO'] ?? '', 'protocolo'=>$r['PROTOCOLO'], 'documentos'=>array('both'=>'o DANFE-COM em PDF e o XML autorizado','pdf'=>'o DANFE-COM em PDF','xml'=>'o XML autorizado')[$format]);
}
function bf_nfcom_mail_validate_template($template) {
    if (!is_array($template) || !isset($template['subject'], $template['body']) || !is_string($template['subject']) || !is_string($template['body']) || trim($template['subject']) === '' || trim($template['body']) === '' || strlen($template['subject']) > 240 || strlen($template['body']) > 8000 || preg_match('/[\r\n]/', $template['subject'])) throw new RuntimeException('Assunto ou texto da mensagem invalido.');
    $allowed = array('nome_cliente','numero','serie','competencia','valor_total','vencimento','nome_provedor','protocolo','documentos');
    preg_match_all('/\{([^{}]+)\}/', $template['subject'] . $template['body'], $tokens);
    foreach ($tokens[1] as $token) if (!in_array($token, $allowed, true)) throw new RuntimeException('Variavel desconhecida: {' . $token . '}');
    if (isset($template['include_logo']) && !is_bool($template['include_logo'])) throw new RuntimeException('Opcao de logo invalida.');
    return array('subject'=>$template['subject'], 'body'=>$template['body'], 'include_logo'=>$template['include_logo'] ?? false);
}
function bf_nfcom_mail_template() {
    $path = bf_nfcom_mail_dir() . '/template.json';
    if (!file_exists($path)) return bf_nfcom_mail_defaults();
    if (!is_readable($path) || filesize($path) > 16000) throw new RuntimeException('Configuracao de mensagem indisponivel.');
    return bf_nfcom_mail_validate_template(json_decode(file_get_contents($path), true));
}
function bf_nfcom_mail_save_template($template) {
    $value = bf_nfcom_mail_validate_template($template); $dir = bf_nfcom_mail_dir();
    if (!is_dir($dir) || !is_writable($dir)) throw new RuntimeException('Diretorio de configuracao indisponivel. Atualize o instalador.');
    $lock = fopen($dir . '/template.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Configuracao ocupada.');
    try {
        $path = $dir . '/template.json';
        if (is_file($path)) {
            $backup=$dir . '/template.backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
            copy($path,$backup);chmod($backup,0600);
        }
        $temp = tempnam($dir, '.template-');
        if ($temp === false || file_put_contents($temp, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) === false) throw new RuntimeException('Nao foi possivel salvar a mensagem.');
        chmod($temp, 0600); rename($temp, $path);
    } finally { flock($lock, LOCK_UN); fclose($lock); }
    return $value;
}
function bf_nfcom_mail_option($name) {
    return bf_nfcom_native_option($name);
}
function bf_nfcom_mail_sender() {
    $from = trim(bf_nfcom_mail_option('end_email'));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Remetente invalido. Configure o servidor de e-mail do MK-Auth.');
    return array('email'=>$from, 'name'=>bf_nfcom_mail_option('realname'), 'transport'=>bf_nfcom_mail_client());
}
function bf_nfcom_mail_extra_recipients($primary,$extra) {
    if (!is_array($extra) || count($extra)>10) throw new RuntimeException('Adicione no maximo 10 e-mails opcionais por nota.');
    $seen=array(strtolower($primary)=>true);$result=array();
    foreach($extra as $email) {
        if(!is_string($email)) throw new RuntimeException('E-mail adicional invalido.');
        $email=trim($email);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;]/',$email)) throw new RuntimeException('Corrija os e-mails adicionais antes de enviar.');
        $key=strtolower($email);if(!isset($seen[$key])) {$seen[$key]=true;$result[]=$email;}
    }
    return $result;
}
function bf_nfcom_mail_plan($bundle, $recipient, $format, $template, $extra=array()) {
    if (!is_string($recipient) || !filter_var($recipient, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;]/', $recipient)) throw new RuntimeException('Informe um unico e-mail de destinatario valido.');
    if (!in_array($format, array('both','pdf','xml'), true)) throw new RuntimeException('Selecione PDF e XML, PDF ou XML.');
    $template = bf_nfcom_mail_validate_template($template); $variables = bf_nfcom_mail_variables($bundle, $format); $replace = array();
    foreach ($variables as $key=>$value) $replace['{' . $key . '}'] = (string)$value;
    $subject = strtr($template['subject'], $replace); $body = strtr($template['body'], $replace);
    if (preg_match('/[\r\n]/', $subject) || strlen($subject)>998) throw new RuntimeException('Assunto resultante invalido.');
    return array('recipient'=>$recipient,'print_layout'=>bf_nfcom_print_layout_current(),'additional_recipients'=>bf_nfcom_mail_extra_recipients($recipient,$extra),'format'=>$format,'subject'=>$subject,'body'=>$body,'include_logo'=>$template['include_logo'],'number'=>$bundle['record']['NUMERO'],'customer'=>$variables['nome_cliente'],'key'=>$bundle['record']['CHAVE']);
}
function bf_nfcom_mail_logo() {
    if (!defined('DIR2MKFILES')) return null;
    $root=rtrim(DIR2MKFILES,'/');
    foreach(array('logo.jpg','logo.png','logo.jpeg') as $name) {
        $file=$root . '/' . $name;
        if (!is_file($file) || !is_readable($file) || filesize($file)>2*1024*1024) continue;
        $info=@getimagesize($file);
        if (!$info || empty($info[0]) || empty($info[1]) || !in_array($info['mime'] ?? '',array('image/jpeg','image/png','image/gif'),true)) continue;
        $scale=min(180/$info[0],70/$info[1],1);
        return array('file'=>$file,'mime'=>$info['mime'],'width'=>max(1,(int)floor($info[0]*$scale)),'height'=>max(1,(int)floor($info[1]*$scale)));
    }
    return null;
}
function bf_nfcom_mail_body($mail,$body,$includeLogo) {
    if (!$includeLogo) {$mail->isHTML(false);$mail->Body=$body;return;}
    $logo=bf_nfcom_mail_logo();
    if ($logo===null) throw new RuntimeException('Logo do provedor indisponivel. Cadastre a logo no MK-Auth ou desative sua inclusao no modelo.');
    $extension=array('image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif')[$logo['mime']];
    if(($mail->bf_transport ?? '')==='Mutt'){
        $mail->addAttachment($logo['file'],'logo-provedor.'.$extension,'base64',$logo['mime']);
        $mail->isHTML(false);$mail->AltBody='';$mail->Body=$body;return;
    }
    $mail->addEmbeddedImage($logo['file'],'bf-nfcom-provider-logo','logo-provedor.'.$extension,'base64',$logo['mime']);
    $safe=nl2br(htmlspecialchars($body,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'));
    $mail->isHTML(true);$mail->AltBody=$body;
    $mail->Body='<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"></head><body style="margin:0;padding:24px;background:#f3f6fa;font-family:Arial,Helvetica,sans-serif;color:#20334a"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center"><table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #dce4ee;border-radius:10px"><tr><td style="padding:24px 28px 18px;border-bottom:1px solid #e4eaf2"><img src="cid:bf-nfcom-provider-logo" width="'.$logo['width'].'" height="'.$logo['height'].'" alt="Logo do provedor" style="display:block;border:0"></td></tr><tr><td style="padding:24px 28px;font-size:15px;line-height:1.65">'.$safe.'</td></tr></table></td></tr></table></body></html>';
}
function bf_nfcom_mail_failure($mail,$exception) {
    $smtp=$mail->getSMTPInstance();$detail=$smtp->getError();
    $code=(string)($detail['smtp_code'] ?? '');
    $text=strtolower($mail->ErrorInfo.' '.$exception->getMessage().' '.($detail['error'] ?? ''));
    if(!preg_match('/^[245][0-9]{2}$/D',$code) && preg_match('/\b([45][0-9]{2})\b/',$text,$match))$code=$match[1];
    $type='smtp';$message='O SMTP nao confirmou o envio. Confira a configuracao antes de tentar novamente.';
    if(in_array($code,array('530','534','535','538'),true) || preg_match('/authenticate|authentication|sasl/',$text)){$type='authentication';$message='Falha de autenticacao SMTP. Confira usuario, senha e permissoes da conta.';}
    elseif(preg_match('/certificate|crypto|ssl|tls/',$text)){$type='tls';$message='Falha de TLS/certificado. Confira host, porta, TLS e cadeia de certificados.';}
    elseif(preg_match('/timed out|timeout/',$text)){$type='timeout';$message='Tempo de conexao esgotado. Confira rede, firewall e porta SMTP.';}
    elseif(preg_match('/getaddrinfo|name resolution|resolve/',$text)){$type='dns';$message='Nao foi possivel resolver o endereco do servidor SMTP.';}
    elseif(preg_match('/connect|connection/',$text)){$type='connection';$message='Falha de conexao com o SMTP. Confira host, porta e firewall.';}
    elseif(in_array($code,array('550','551','553'),true)){$type='recipient_rejected';$message='Endereco ou envio rejeitado pelo servidor SMTP. Confira destinatario, remetente e politica do provedor.';}
    return array('error_type'=>$type,'smtp_code'=>preg_match('/^[245][0-9]{2}$/D',$code)?$code:null,'error'=>$message.(preg_match('/^[245][0-9]{2}$/D',$code)?' Codigo SMTP: '.$code.'.':''));
}
function bf_nfcom_mail_client_value($value) {
    if($value==='mutt')return 'Mutt';
    if($value==='php')return 'PHPMailer';
    if($value==='desativado')throw new RuntimeException('Envio de e-mail desativado no MK-Auth.');
    if($value==='sendemail')throw new RuntimeException('O sistema esta selecionado para SendEmail. Para enviar e testar pelo addon, selecione Mutt ou PHPMailer em Opcoes > E-mail > Servidor e grave.');
    throw new RuntimeException('Cliente de e-mail nativo nao suportado: selecione Mutt ou PHPMailer.');
}
function bf_nfcom_mail_client(){return bf_nfcom_mail_client_value(bf_nfcom_mail_option('client_smtp'));}
function bf_nfcom_mail_mutt_draft($mail) {
    $mime=$mail->getSentMIMEMessage();$head=explode("\r\n\r\n",$mime,2)[0];
    $head=preg_replace('/(?:^|\r\n)Content-(?:Type|Transfer-Encoding):[^\r\n]*(?:\r\n[ \t][^\r\n]*)*/i','',$head);
    $boundary='bfmutt_'.bin2hex(random_bytes(20));
    $body='--'.$boundary."\r\nContent-Type: ".$mail->ContentType."; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($mail->Body));
    foreach($mail->getAttachments() as $part){
        $name=preg_replace('/[^A-Za-z0-9._-]/','_',$part[2]);$data=$part[5]?$part[0]:file_get_contents($part[0]);
        $body.='--'.$boundary."\r\nContent-Type: ".$part[4].'; name="'.$name."\"\r\nContent-Disposition: ".$part[6].'; filename="'.$name."\"\r\nContent-Transfer-Encoding: base64\r\n";
        if($part[6]==='inline')$body.='Content-ID: <'.$part[7].">\r\n";
        $body.="\r\n".chunk_split(base64_encode($data));
    }
    return $head."\r\nContent-Type: multipart/mixed; boundary=\"".$boundary."\"\r\n\r\n".$body.'--'.$boundary."--\r\n";
}
function bf_nfcom_mail_send_selected($mail) {
    if($mail->bf_transport==='PHPMailer')return $mail->send();
    if($mail->bf_transport!=='Mutt')throw new RuntimeException('Cliente de envio invalido.');
    $binary=defined('KERNEL2LINUX') && in_array(KERNEL2LINUX,array('3.16','4.9'),true)?'/usr/bin/mutt':'/usr/bin/mutt2';
    $config=defined('BF_NFCOM_MUTT_TEST_CONFIG') && PHP_SAPI==='cli'?BF_NFCOM_MUTT_TEST_CONFIG:'/opt/mk-auth/etc/mutt.cfg';
    if(!is_executable($binary)||!is_readable($config)||!is_executable('/usr/bin/timeout'))throw new RuntimeException('Executavel ou configuracao nativa do Mutt indisponivel.');
    $work=bf_nfcom_workdir();
    try {
        if(!$mail->preSend())throw new RuntimeException('Falha ao preparar a mensagem para o Mutt.');
        $draft=$work.'/message.eml';file_put_contents($draft,bf_nfcom_mail_mutt_draft($mail));chmod($draft,0600);
        $command='/usr/bin/timeout --signal=TERM 45s '.escapeshellarg($binary).' -F '.escapeshellarg($config).' -H '.escapeshellarg($draft);
        foreach($mail->getBccAddresses() as $address)$command.=' -b '.escapeshellarg($address[0]);
        $descriptors=array(0=>array('file','/dev/null','r'),1=>array('file',$work.'/stdout','w'),2=>array('file',$work.'/stderr','w'));
        $process=proc_open($command,$descriptors,$pipes);
        if(!is_resource($process))throw new RuntimeException('Nao foi possivel iniciar o Mutt.');
        $code=proc_close($process);
        if($code!==0){
            $mail->ErrorInfo=$code===124?'Mutt timeout':substr((string)file_get_contents($work.'/stderr'),0,12000);
            throw new RuntimeException('O Mutt nao confirmou o envio.');
        }
        return true;
    }finally{bf_nfcom_clean_workdir($work);}
}
function bf_nfcom_mail_transport($sender) {
    $root = defined('DIR2LIBS') ? rtrim(DIR2LIBS,'/') : dirname(__DIR__,3) . '/libs';
    require_once $root . '/PHPMailer/class.phpmailer.php';
    require_once $root . '/PHPMailer/class.smtp.php';
    $client=bf_nfcom_mail_client();
    if(isset($sender['transport']) && $sender['transport']!==$client)throw new RuntimeException('Cliente de e-mail alterado. Abra uma nova previa.');
    if($client==='Mutt'){
        $mail=new PHPMailer(true);$mail->isSMTP();$mail->bf_transport='Mutt';$mail->XMailer='MK-Auth addon / Mutt';$mail->CharSet='UTF-8';$mail->setFrom($sender['email'],$sender['name']);return $mail;
    }
    $host = trim(bf_nfcom_mail_option('servidor_email')); $port = (int)bf_nfcom_mail_option('porta_email');
    if ($host === '' || preg_match('/[\r\n;]/', $host) || $port < 1 || $port > 65535) throw new RuntimeException('Servidor SMTP invalido.');
    if (bf_nfcom_mail_option('tls_email') !== 'yes') throw new RuntimeException('Ative TLS no servidor de e-mail do MK-Auth.');
    $ca = null;
    foreach (array(ini_get('openssl.cafile'),'/etc/ssl/certs/ca-certificates.crt',openssl_get_cert_locations()['default_cert_file']) as $path) if (is_string($path) && $path !== '' && is_readable($path)) { $ca=$path; break; }
    if ($ca === null) throw new RuntimeException('Cadeia de certificados TLS indisponivel no servidor.');
    $mail = new PHPMailer(true);$mail->bf_transport='PHPMailer'; $mail->isSMTP(); $mail->SMTPAuth = true; $mail->SMTPDebug = 0;
    $mail->Host=$host; $mail->Port=$port; $mail->Username=bf_nfcom_mail_option('usuario_email'); $mail->Password=bf_nfcom_mail_option('senha_email');
    if ($mail->Username === '' || $mail->Password === '') throw new RuntimeException('Credenciais SMTP nao configuradas.');
    $mail->SMTPSecure=$port===465?'ssl':'tls'; $mail->SMTPOptions=array('ssl'=>array('cafile'=>$ca,'verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false));
    $mail->Timeout=25; $mail->Timelimit=40; $mail->CharSet='UTF-8'; $mail->setFrom($sender['email'],$sender['name']); $mail->isHTML(false);
    return $mail;
}
function bf_nfcom_mail_attachments($bundle, $format, $work,$layout=null) {
    if (!in_array($format,array('both','pdf','xml'),true)) throw new RuntimeException('Formato de anexo invalido.');
    $files=array();$number=$bundle['record']['NUMERO'];
    if ($format !== 'xml') {
        $pdf=bf_nfcom_pdf_file(array($bundle['record']),$work,$layout);
        $files[]=array('file'=>$pdf,'name'=>'DANFE-COM-' . $number . '.pdf','mime'=>'application/pdf','hash'=>hash_file('sha256',$pdf));
    }
    if ($format !== 'pdf') {
        $xml=$work . '/authorized.xml';file_put_contents($xml,$bundle['xml']);chmod($xml,0600);
        $files[]=array('file'=>$xml,'name'=>'NFCom-' . $number . '.xml','mime'=>'application/xml','hash'=>hash('sha256',$bundle['xml']));
    }
    return $files;
}
function bf_nfcom_mail_deliver($link, $plan, $id, $operator) {
    if (!preg_match('/^[a-f0-9]{48}$/D', $id)) throw new RuntimeException('Identificador de envio invalido.');
    $dir = bf_nfcom_mail_dir();
    if (!is_dir($dir . '/receipts') || !is_writable($dir . '/receipts')) throw new RuntimeException('Registro de envio indisponivel. Atualize o instalador.');
    $receipt = $dir . '/receipts/' . $id . '.json';
    $lock = fopen($dir . '/receipts/' . $id . '.lock','c');
    if (!$lock) throw new RuntimeException('Sem acesso de escrita ao controle de envio. Atualize o instalador.');
    if (!flock($lock, LOCK_EX | LOCK_NB)) {fclose($lock);throw new RuntimeException('Este envio ja esta em processamento.');}
    $work = null; $state = null;
    try {
        if (is_file($receipt)) return json_decode(file_get_contents($receipt), true);
        if (($plan['expires'] ?? 0) < time()) throw new RuntimeException('Previa expirada. Abra o envio novamente.');
        $bundle=bf_nfcom_bundle($link,$plan['uuid']);
        if ($bundle['record']['CHAVE'] !== $plan['key']) throw new RuntimeException('Documento mudou apos a previa.');
        $sender=bf_nfcom_mail_sender();
        if ($sender !== $plan['sender']) throw new RuntimeException('Remetente alterado. Confira uma nova previa.');
        $mail=bf_nfcom_mail_transport($sender); $mail->addAddress($plan['recipient']);foreach(bf_nfcom_mail_extra_recipients($plan['recipient'],$plan['additional_recipients'] ?? array()) as $email)$mail->addBCC($email); $mail->Subject=$plan['subject'];bf_nfcom_mail_body($mail,$plan['body'],!empty($plan['include_logo']));
        $work=bf_nfcom_workdir(); $hashes=array();
        foreach (bf_nfcom_mail_attachments($bundle,$plan['format'],$work,$plan['print_layout'] ?? null) as $attachment) {
            $mail->addAttachment($attachment['file'],$attachment['name'],'base64',$attachment['mime']);$hashes[$attachment['name']]=$attachment['hash'];
        }
        $state=array('status'=>'sending','recipient'=>$plan['recipient'],'additional_recipients'=>$plan['additional_recipients'] ?? array(),'from'=>$sender['email'],'transport'=>$sender['transport'],'number'=>$plan['number'],'format'=>$plan['format'],'include_logo'=>!empty($plan['include_logo']),'operator'=>$operator,'started_at'=>date(DATE_ATOM),'attachments'=>$hashes);
        if (file_put_contents($receipt,json_encode($state,JSON_UNESCAPED_UNICODE))===false) throw new RuntimeException('Nao foi possivel registrar o envio.');
        chmod($receipt,0600);
        try {
            if (!bf_nfcom_mail_send_selected($mail)) throw new RuntimeException('SMTP nao confirmou o envio.');
            $state['status']='accepted_by_smtp';$state['message_id']=$mail->getLastMessageID();
        } catch (Throwable $e) {
            $state['status']='failed_or_uncertain';
            // Native SMTP debug and credentials are never logged or returned.
            $state=array_merge($state,bf_nfcom_mail_failure($mail,$e));
        }
        $state['finished_at']=date(DATE_ATOM);file_put_contents($receipt,json_encode($state,JSON_UNESCAPED_UNICODE));
        return $state;
    } finally { bf_nfcom_clean_workdir($work);flock($lock,LOCK_UN);fclose($lock); }
}
function bf_nfcom_mail_test_message($sender,$includeLogo=false) {
    if(!isset($sender['transport'])||!in_array($sender['transport'],array('Mutt','PHPMailer'),true))throw new RuntimeException('Cliente de teste invalido.');
    $logoText=$includeLogo?($sender['transport']==='Mutt'?'Logo do provedor: enviada como anexo.':'Logo do provedor: incorporada no corpo da mensagem.'):'Logo do provedor: não incluída.';
    return array('subject'=>'Teste via '.$sender['transport'].($includeLogo?' [com logo]':' [sem logo]').' - '.$sender['name'],'body'=>"Olá!\n\nEsta mensagem foi enviada para verificar o funcionamento do serviço de e-mail.\n\nEnviado via ".$sender['transport'].".\n".$logoText."\n\nSe você recebeu este e-mail, o envio e a entrega para este destinatário foram concluídos.\n\nAtenciosamente,\n".$sender['name']);
}
function bf_nfcom_mail_send_test($recipient,$sender,$id,$operator,$includeLogo=false) {
    if (!is_string($recipient) || !filter_var($recipient,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;]/',$recipient) || !preg_match('/^[a-f0-9]{48}$/D',$id)) throw new RuntimeException('Destinatario de teste invalido.');
    $dir=bf_nfcom_mail_dir() . '/receipts';
    if (!is_dir($dir) || !is_writable($dir)) throw new RuntimeException('Registro de envio indisponivel. Atualize o instalador.');
    $receipt=$dir . '/' . $id . '.json';$lock=fopen($dir . '/' . $id . '.lock','c');
    if (!$lock) throw new RuntimeException('Sem acesso de escrita ao controle do teste. Atualize o instalador ou revise a protecao do servidor.');
    if (!flock($lock,LOCK_EX|LOCK_NB)) {fclose($lock);throw new RuntimeException('Teste ja esta em andamento.');}
    try {
        if (is_file($receipt)) return json_decode(file_get_contents($receipt),true);
        if ($sender !== bf_nfcom_mail_sender()) throw new RuntimeException('Remetente mudou. Reabra o teste para conferir.');
        $mail=bf_nfcom_mail_transport($sender);$mail->addAddress($recipient);
        $message=bf_nfcom_mail_test_message($sender,$includeLogo);$mail->Subject=$message['subject'];
        $body=$message['body'];
        bf_nfcom_mail_body($mail,$body,$includeLogo);
        $state=array('status'=>'sending','type'=>'smtp_test','include_logo'=>(bool)$includeLogo,'recipient'=>$recipient,'from'=>$sender['email'],'transport'=>$sender['transport'],'operator'=>$operator,'started_at'=>date(DATE_ATOM));
        if (file_put_contents($receipt,json_encode($state))===false) throw new RuntimeException('Falha ao registrar o teste.');
        chmod($receipt,0600);
        try {
            if (!bf_nfcom_mail_send_selected($mail)) throw new RuntimeException('SMTP nao confirmou.');
            $state['status']='accepted_by_smtp';$state['message_id']=$mail->getLastMessageID();
        } catch(Throwable $e) {
            $state['status']='failed_or_uncertain';$state=array_merge($state,bf_nfcom_mail_failure($mail,$e));
        }
        $state['finished_at']=date(DATE_ATOM);file_put_contents($receipt,json_encode($state));
        return $state;
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
