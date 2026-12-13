<?php
function bf_nfcom_print_config_dir(){return defined('BF_NFCOM_MAIL_TEST_DIR')&&PHP_SAPI==='cli'?BF_NFCOM_MAIL_TEST_DIR:'/var/lib/mkauth-nfcom-mail';}
function bf_nfcom_print_layout_validate($layout){if(!in_array($layout,array('classic','moc'),true))throw new RuntimeException('Modelo de impressao invalido.');return $layout;}
function bf_nfcom_print_layout_current(){
    $file=bf_nfcom_print_config_dir().'/print-layout.json';if(!is_file($file))return 'classic';
    if(!is_readable($file)||filesize($file)>2048)throw new RuntimeException('Configuracao do modelo indisponivel.');
    $value=json_decode(file_get_contents($file),true);return bf_nfcom_print_layout_validate($value['layout'] ?? null);
}
function bf_nfcom_print_layout_save($layout){
    $layout=bf_nfcom_print_layout_validate($layout);$dir=bf_nfcom_print_config_dir();if(!is_dir($dir)||!is_writable($dir))throw new RuntimeException('Diretorio de configuracao indisponivel.');
    $lock=fopen($dir.'/print-layout.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Configuracao ocupada.');
    try{$file=$dir.'/print-layout.json';if(is_file($file)){$backup=$dir.'/print-layout.backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';if(!copy($file,$backup))throw new RuntimeException('Falha ao criar backup do modelo.');chmod($backup,0600);}
    $tmp=tempnam($dir,'.print-');if($tmp===false||file_put_contents($tmp,json_encode(array('layout'=>$layout)))===false)throw new RuntimeException('Nao foi possivel salvar o modelo.');chmod($tmp,0600);if(!rename($tmp,$file))throw new RuntimeException('Falha ao salvar o modelo.');
    }finally{flock($lock,LOCK_UN);fclose($lock);}return $layout;
}
