<?php
require __DIR__.'/test-nfcom-xml.php';
define('BF_NFCOM_MAIL_TEST_DIR',sys_get_temp_dir().'/bf-nfcom-layout-test-'.bin2hex(random_bytes(8)));mkdir(BF_NFCOM_MAIL_TEST_DIR,0700);
require __DIR__.'/../addon/nfcom_print_config.php';require __DIR__.'/../addon/nfcom_moc_render.php';
function bf_nfcom_print_logo_data(){return null;}
function bf_nfcom_qr_data($record,$work){return 'data:image/png;base64,AA==';}
check(bf_nfcom_print_layout_current()==='classic','Modelo atual preservado por padrao');
bf_nfcom_print_layout_save('moc');check(bf_nfcom_print_layout_current()==='moc','Selecao do modelo novo');bf_nfcom_print_layout_save('classic');check(count(glob(BF_NFCOM_MAIL_TEST_DIR.'/print-layout.backup-*'))===1,'Backup da selecao');
check((fileperms(BF_NFCOM_MAIL_TEST_DIR.'/print-layout.json')&0777)===0600,'Configuracao privada');
$bad=false;try{bf_nfcom_print_layout_save('../../modelo01');}catch(RuntimeException $e){$bad=true;}check($bad,'Somente modelos permitidos');
check(bf_moc_bank_barcode(str_repeat('0',44))===null&&bf_moc_bank_barcode('https://externo.test')===null,'Codigos invalidos nao viram cobranca');check(!bf_moc_pix_valid('00020163040000'),'Pix com CRC invalido rejeitado');
$changed=str_replace('<gFat>','<assinante><iCodAssinante>ASSINANTE-XML</iCodAssinante><nContrato>CONTRATO-XML</nContrato></assinante><gFat>',$xml);
$changed=str_replace('<xProd>SERVICO A</xProd>','<xProd>SERVICO A</xProd><uMed>4</uMed><cClass>5000001</cClass><indDevolucao>1</indDevolucao>',$changed);
$modern=bf_nfcom_parse($changed,$key);$html=bf_nfcom_moc_html(array($modern),sys_get_temp_dir());
check(strpos($html,'ASSINANTE-XML')!==false&&strpos($html,'CONTRATO-XML')!==false,'Assinante e contrato historicos');check(strpos($html,'(Devolução)')!==false&&strpos($html,'-50,00')!==false,'Devolucao e natureza negativa');
check(strpos($html,'SERVICO B')!==false&&strpos($html,'RUA ANTIGA')!==false&&strpos($html,'COFINS R$')!==false,'Itens e campos fiscais');check(strpos($html,'COBRANÇA / PAGAMENTO')===false,'Sem codigo valido nao cria cobranca');
$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BF_NFCOM_MAIL_TEST_DIR,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($iterator as $file){if($file->isDir())rmdir($file->getPathname());else unlink($file->getPathname());}rmdir(BF_NFCOM_MAIL_TEST_DIR);
echo "OK: modelo opcional, backup, dados XML, devolucao, deducao e pagamentos ausentes/invalidos.\n";
