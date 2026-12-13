<?php
require_once __DIR__.'/nfcom_mail_service.php';
function bf_nfcom_mutt_query($variable) {
    if(!in_array($variable,array('smtp_url','smtp_pass'),true))throw new RuntimeException('Consulta Mutt invalida.');
    $binary=defined('KERNEL2LINUX') && in_array(KERNEL2LINUX,array('3.16','4.9'),true)?'/usr/bin/mutt':'/usr/bin/mutt2';
    if(!is_executable($binary)||!is_readable('/opt/mk-auth/etc/mutt.cfg'))throw new RuntimeException('Configuracao nativa do Mutt indisponivel.');
    $work=bf_nfcom_workdir();
    try{
        $command='LC_ALL=C /usr/bin/timeout 5s '.escapeshellarg($binary).' -F /opt/mk-auth/etc/mutt.cfg -Q '.escapeshellarg($variable);
        $process=proc_open($command,array(0=>array('file','/dev/null','r'),1=>array('pipe','w'),2=>array('file',$work.'/query-error','w')),$pipes);
        if(!is_resource($process))throw new RuntimeException('Nao foi possivel consultar o Mutt.');
        $output=stream_get_contents($pipes[1],16385);fclose($pipes[1]);$code=proc_close($process);
        if($code!==0||strlen($output)>16384)throw new RuntimeException('Nao foi possivel ler a configuracao nativa do Mutt.');
        $prefix=$variable.'=';$output=trim($output);
        if(strpos($output,$prefix)!==0)throw new RuntimeException('Formato de configuracao Mutt incompativel.');
        $value=substr($output,strlen($prefix));
        if(isset($value[0])&&$value[0]==='"'){$decoded=json_decode($value,true);if(!is_string($decoded))throw new RuntimeException('Formato de configuracao Mutt incompativel.');return $decoded;}
        return $value;
    }finally{bf_nfcom_clean_workdir($work);}
}
function bf_nfcom_smtp_probe_profile() {
    $client=bf_nfcom_mail_client();
    $profile=array('transport'=>$client,'host'=>trim(bf_nfcom_mail_option('servidor_email')),'port'=>(int)bf_nfcom_mail_option('porta_email'),'user'=>bf_nfcom_mail_option('usuario_email'),'password'=>bf_nfcom_mail_option('senha_email'),'tls'=>bf_nfcom_mail_option('tls_email')==='yes');
    if($client==='Mutt'){
        $url=parse_url(bf_nfcom_mutt_query('smtp_url'));
        if(!$url||!isset($url['host'],$url['scheme'])||!in_array($url['scheme'],array('smtp','smtps'),true))throw new RuntimeException('URL SMTP nativa do Mutt invalida.');
        $profile['host']=$url['host'];$profile['port']=$url['port'] ?? ($url['scheme']==='smtps'?465:25);
        $profile['user']=rawurldecode($url['user'] ?? '');$profile['password']=isset($url['pass'])?rawurldecode($url['pass']):bf_nfcom_mutt_query('smtp_pass');
        $profile['implicit_tls']=$url['scheme']==='smtps';
    }else $profile['implicit_tls']=$profile['port']===465;
    if($profile['host']===''||preg_match('/[\r\n;\/]/',$profile['host'])||$profile['port']<1||$profile['port']>65535)throw new RuntimeException('Host ou porta SMTP invalido.');
    return $profile;
}
function bf_nfcom_smtp_verify_saved($expected) {
    $keys=array('client_smtp','realname','end_email','servidor_email','usuario_email','porta_email','tls_email');
    if(!is_array($expected))throw new RuntimeException('Confirmacao da configuracao ausente.');
    foreach($keys as $key){
        if(!isset($expected[$key])||!is_string($expected[$key]))throw new RuntimeException('Confirmacao da configuracao incompleta.');
        $saved=bf_nfcom_mail_option($key);
        if($key==='tls_email')$saved=$saved==='yes'?'yes':'no';
        if(trim($saved)!==trim($expected[$key]))throw new RuntimeException('A configuracao salva difere do formulario. Confira o salvamento antes de testar.');
    }
    if(!isset($expected['password_hash'])||!is_string($expected['password_hash'])||!hash_equals(hash('sha256',bf_nfcom_mail_option('senha_email')),$expected['password_hash']))throw new RuntimeException('Nao foi possivel confirmar o salvamento da senha. Confira a configuracao nativa.');
}
function bf_nfcom_smtp_probe($profile) {
    $root=defined('DIR2LIBS')?rtrim(DIR2LIBS,'/'):'/opt/mk-auth/libs';
    require_once $root.'/PHPMailer/class.phpmailer.php';require_once $root.'/PHPMailer/class.smtp.php';
    $smtp=new SMTP();$smtp->do_debug=0;$smtp->Timeout=12;$smtp->Timelimit=15;
    $mail=new class($smtp){public $ErrorInfo='';private $smtp;public function __construct($smtp){$this->smtp=$smtp;}public function getSMTPInstance(){return $this->smtp;}};$stages=array();$stage='connection';
    try{
        if(!$profile['tls']&&!$profile['implicit_tls'])throw new RuntimeException('Ative TLS para validar a autenticacao com seguranca.');
        $ca='/etc/ssl/certs/ca-certificates.crt';if(!is_readable($ca))throw new RuntimeException('Cadeia de certificados TLS indisponivel.');
        $options=array('ssl'=>array('cafile'=>$ca,'verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false));
        $host=($profile['implicit_tls']?'ssl://':'').$profile['host'];
        if(!$smtp->connect($host,$profile['port'],12,$options))throw new RuntimeException('Falha de conexao SMTP.');
        $stages[]=array('step'=>'connection','ok'=>true,'message'=>'Servidor de saida respondeu.');
        if(!$smtp->hello('mkauth.local'))throw new RuntimeException('Servidor nao confirmou EHLO.');
        $stage='tls';
        if(!$profile['implicit_tls'] && (!$smtp->startTLS()||!$smtp->hello('mkauth.local')))throw new RuntimeException('Falha no TLS SMTP.');
        $stages[]=array('step'=>'tls','ok'=>true,'message'=>'Conexao TLS estabelecida.');$stage='authentication';
        if($profile['user']===''||$profile['password']===''||!$smtp->authenticate($profile['user'],$profile['password']))throw new RuntimeException('Falha de autenticacao SMTP.');
        $stages[]=array('step'=>'authentication','ok'=>true,'message'=>'Autenticacao aceita pelo servidor.');
        return array('ok'=>true,'transport'=>$profile['transport'],'stages'=>$stages,'message'=>'Conexao e autenticacao SMTP validadas com os dados salvos. Esta sondagem nao executa o cliente de envio nem envia mensagem. Use Enviar e-mail de teste para validar o cliente e a entrega.');
    }catch(Throwable $e){
        $mail->ErrorInfo=$e->getMessage();$error=bf_nfcom_mail_failure($mail,$e);
        $stages[]=array('step'=>$stage,'ok'=>false,'message'=>$error['error']);
        return array_merge(array('ok'=>false,'transport'=>$profile['transport'],'stages'=>$stages,'message'=>$error['error']),$error);
    }finally{if($smtp->connected())$smtp->quit(true);$smtp->close();}
}
