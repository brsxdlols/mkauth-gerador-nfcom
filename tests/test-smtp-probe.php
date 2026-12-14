<?php
class MKAC_OPCAO {
    public static $values=array('client_smtp'=>'mutt','realname'=>'Provedor','end_email'=>'from@example.com','servidor_email'=>'smtp.example.com','usuario_email'=>'from@example.com','porta_email'=>'587','tls_email'=>'yes','senha_email'=>'fixture-only');
    public static function FKTMUKMKMMHMMMAKTAMMUAMKHKAAMKMKU($name,$optional=null){return self::$values[$name];}
}
require __DIR__.'/../addon/nfcom_smtp_probe.php';
$expected=MKAC_OPCAO::$values;unset($expected['senha_email']);$expected['password_hash']=hash('sha256','fixture-only');
bf_nfcom_smtp_verify_saved($expected);
foreach(array('servidor_email','password_hash','client_smtp') as $key){$bad=$expected;$bad[$key]='diferente';$failed=false;try{bf_nfcom_smtp_verify_saved($bad);}catch(RuntimeException $e){$failed=true;}if(!$failed)throw new Exception('Divergencia nao detectada: '.$key);}
echo "OK: confirmacao dos dados persistidos e rejeicao de host, cliente ou senha divergentes. Nenhuma conexao efetuada.\n";
