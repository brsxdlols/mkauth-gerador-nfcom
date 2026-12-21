<?php
/* Optional DANFE-COM presentation. Fiscal content comes only from the authorized XML. */
function bf_moc_e($v){return htmlspecialchars($v===null||$v===''?'—':(string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function bf_moc_number($v,$places=2){return $v===null||$v===''?'—':bf_nfcom_decimal($v,$places);}
function bf_moc_document($v){$d=preg_replace('/\D/','',(string)$v);if(strlen($d)===14)return substr($d,0,2).'.'.substr($d,2,3).'.'.substr($d,5,3).'/'.substr($d,8,4).'-'.substr($d,12);if(strlen($d)===11)return substr($d,0,3).'.'.substr($d,3,3).'.'.substr($d,6,3).'-'.substr($d,9);return $v;}
function bf_moc_address($r,$prefix){$parts=array();foreach(array('ENDERECO','COMPLEMENTO','BAIRRO') as $key)if(!empty($r[$prefix.$key]))$parts[]=$r[$prefix.$key];$city=trim(($r[$prefix.'CIDADE'] ?? '').'/'.($r[$prefix.'ESTADO'] ?? ''),'/');if($city!=='')$parts[]=$city;if(!empty($r[$prefix.'CEP']))$parts[]='CEP '.$r[$prefix.'CEP'];return implode(' — ',$parts);}
function bf_moc_mod10($digits){$sum=0;$weight=2;for($i=strlen($digits)-1;$i>=0;$i--){$n=(int)$digits[$i]*$weight;$sum+=intdiv($n,10)+$n%10;$weight=$weight===2?1:2;}return (10-$sum%10)%10;}
function bf_moc_bank_barcode($value){
    if(!is_string($value)||preg_match('/[^0-9.\s]/',$value))return null;$d=preg_replace('/\D/','',$value);if(preg_match('/^0+$/',$d))return null;
    if(strlen($d)===47){foreach(array(array(0,9,9),array(10,10,20),array(21,10,31)) as $b)if(bf_moc_mod10(substr($d,$b[0],$b[1]))!==(int)$d[$b[2]])return null;$d=substr($d,0,4).$d[32].substr($d,33,14).substr($d,4,5).substr($d,10,10).substr($d,21,10);}
    if(strlen($d)!==44||$d[0]==='8'||$d[3]!=='9')return null;
    $data=substr($d,0,4).substr($d,5);$sum=0;$weight=2;for($i=42;$i>=0;$i--){$sum+=(int)$data[$i]*$weight;$weight=$weight===9?2:$weight+1;}$dv=11-$sum%11;if($dv===0||$dv===10||$dv===11)$dv=1;
    return (int)$d[4]===$dv?$d:null;
}
function bf_moc_barcode_image($digits){
    if(!function_exists('imagecreatetruecolor'))return null;$file=rtrim(defined('DIR2LIBS')?DIR2LIBS:'/opt/mk-auth/libs','/').'/bancos/codigo_barras.php';if(!is_readable($file))return null;
    static $tiles=null;if($tiles===null){$bolcode=array();include $file;$tiles=$bolcode;}
    $keys=array_merge(array('AA'),str_split($digits,2),array('ZZ'));$parts=array();$width=24;
    foreach($keys as $key){if(!isset($tiles[$key]))return null;$im=@imagecreatefromstring(base64_decode(substr($tiles[$key],strpos($tiles[$key],',')+1)));if(!$im)return null;$parts[]=$im;$width+=imagesx($im);}
    $image=imagecreatetruecolor($width,60);$white=imagecolorallocate($image,255,255,255);imagefill($image,0,0,$white);$x=12;
    foreach($parts as $im){imagecopy($image,$im,$x,10,0,0,imagesx($im),imagesy($im));$x+=imagesx($im);imagedestroy($im);}ob_start();imagepng($image);$png=ob_get_clean();imagedestroy($image);return 'data:image/png;base64,'.base64_encode($png);
}
function bf_moc_pix_valid($payload){if(!is_string($payload)||strlen($payload)>2048||strpos($payload,'000201')!==0||!preg_match('/6304([0-9A-Fa-f]{4})$/D',$payload,$m))return false;$data=substr($payload,0,-4);$crc=0xffff;for($i=0;$i<strlen($data);$i++){$crc^=ord($data[$i])<<8;for($j=0;$j<8;$j++)$crc=(($crc&0x8000)?($crc<<1)^0x1021:$crc<<1)&0xffff;}return strtoupper($m[1])===str_pad(strtoupper(dechex($crc)),4,'0',STR_PAD_LEFT);}
function bf_moc_payment($r,$work){
    $m=$r['moc'] ?? array();$native=$r['billing_native'] ?? array();$barcode=bf_moc_bank_barcode($native['barcode'] ?? null);$source='titulo nativo';if($barcode===null){$barcode=bf_moc_bank_barcode($m['barcode'] ?? null);$source='XML autorizado';}
    $pix=$m['pix'] ?? null;$pixValid=bf_moc_pix_valid($pix);$pixUrl=null;if(is_string($pix)){ $u=parse_url($pix);if(isset($u['scheme'],$u['host'])&&$u['scheme']==='https'&&!isset($u['user'])&&!isset($u['pass']))$pixUrl=$pix;}
    if($barcode===null&&!$pixValid&&$pixUrl===null)return '';
    $html='<section class="moc-payment"><h2>COBRANÇA / PAGAMENTO</h2><p class="moc-note">Informações de cobrança, separadas do documento fiscal acima.</p>';
    if(!empty($native['title']))$html.='<p>Título '.bf_moc_e($native['title']).' · Vencimento: '.bf_moc_e($native['due']?bf_nfcom_date(substr($native['due'],0,10)):null).' · Valor da cobrança: R$ '.bf_moc_number($native['amount'] ?? null).'</p>';
    if(strtoupper(trim($native['status'] ?? ''))==='PAGO')return $html.'<p><strong>Título consta como pago no MK-Auth.</strong></p></section>';
    $html.='<div class="moc-payment-grid'.($barcode===null?' moc-payment-pix-only':((!$pixValid&&$pixUrl===null)?' moc-payment-bank-only':'')).'"><div class="moc-bank">';
    if($barcode!==null){$amount=substr($barcode,9,10);$nativeAmount=$native['amount'] ?? null;$match=true;if($nativeAmount!==null&&preg_match('/^\d+(?:\.\d{1,2})?$/D',(string)$nativeAmount)){$p=explode('.',$nativeAmount);$cents=ltrim($p[0].str_pad($p[1] ?? '',2,'0'),'0');$match=(int)$amount===0||ltrim($amount,'0')===$cents;}
        if($match){$image=bf_moc_barcode_image($barcode);$html.='<p><strong>Código de barras do boleto</strong> <span class="moc-note">('.bf_moc_e($source).')</span></p>';if($image)$html.='<img class="moc-barcode" alt="Código de barras do boleto" src="'.bf_moc_e($image).'">';$html.='<p class="moc-digits">'.bf_moc_e($barcode).'</p>';}else $html.='<p>Código de pagamento não exibido: valor divergente do título nativo.</p>';
    }
    $html.='</div><div class="moc-pay-pix">';
    if($pixValid){$qr=bf_nfcom_qr_data(array('qr'=>$pix),$work);$html.='<div class="moc-pix"><img src="'.bf_moc_e($qr).'" alt="QR Code Pix"><strong>Pix da cobrança</strong><p class="moc-pix-code">'.bf_moc_e($pix).'</p></div>';}
    elseif($pixUrl!==null)$html.='<p><a href="'.bf_moc_e($pixUrl).'">Acessar a cobrança Pix informada no XML</a></p>';
    return $html.'</div></div></section>';
}
function bf_moc_authorized_at($r){$value=$r['moc']['authorized_at'] ?? null;if($value===null)return null;$date=new DateTimeImmutable($value);$uf=$r['PROVEDORESTADO'] ?? '';$zones=array('AC'=>'America/Rio_Branco','AM'=>'America/Manaus','RR'=>'America/Boa_Vista','RO'=>'America/Porto_Velho','MT'=>'America/Cuiaba','MS'=>'America/Campo_Grande');return $date->setTimezone(new DateTimeZone($zones[$uf] ?? 'America/Sao_Paulo'))->format('d/m/Y H:i:s P');}
function bf_nfcom_moc_html($records,$work){
    $style=file_get_contents(__DIR__.'/print/moc.css');$html='<!doctype html><html lang="pt-BR"><head><meta charset="UTF-8"><title>DANFE-COM</title><style>'.$style.'</style></head><body>';$logo=bf_nfcom_print_logo_data();
    foreach($records as $r){$m=$r['moc'] ?? array();$qr=bf_nfcom_qr_data($r,$work);$html.='<article class="moc-document">';
        if($r['AMBIENTE']==='2')$html.='<div class="moc-alert">EMITIDO EM AMBIENTE DE HOMOLOGAÇÃO — SEM VALOR FISCAL</div>';
        $html.='<header class="moc-header"><div class="moc-brand">'.($logo?'<img alt="Logo do provedor" src="'.bf_moc_e($logo).'">':'').'<strong>'.bf_moc_e($r['PROVEDORRAZAO']).'</strong><p>CNPJ '.bf_moc_e(bf_moc_document($r['PROVEDORCNPJ'])).' · IE '.bf_moc_e($r['PROVEDORIE']).'</p><p>'.bf_moc_e(bf_moc_address($r,'PROVEDOR')).'</p></div><div class="moc-heading"><h1>DANFE-COM</h1><p>Documento Auxiliar da Nota Fiscal Fatura de Serviços de Comunicação Eletrônica</p><strong>NFCom '.bf_moc_e($r['NUMERO']).' · Série '.bf_moc_e($r['SERIE']).'</strong><p>Emissão: '.bf_moc_e(substr($r['EMISSAO'],0,10)).'</p></div></header>';
        $html.='<section class="moc-subscriber"><h2>ASSINANTE / DESTINATÁRIO</h2><strong>'.bf_moc_e($r['CLIENTE_NOME']).'</strong><p>CPF/CNPJ: '.bf_moc_e(bf_moc_document($r['CLIENTE_CPF'])).' · Código do assinante: '.bf_moc_e($m['subscriber'] ?? null).'</p><p>'.bf_moc_e(bf_moc_address($r,'CLIENTE_')).'</p><p>Contrato: '.bf_moc_e($m['contract'] ?? null).' · Telefone: '.bf_moc_e($m['phone'] ?? $r['CLIENTE_TELEFONE'] ?? null).'</p></section>';
        $html.='<table class="moc-summary"><tr><td>COMPETÊNCIA<strong>'.bf_moc_e($r['REF']).'</strong></td><td>PERÍODO DE USO<strong>'.bf_moc_e(empty($m['period_start'])?null:bf_nfcom_date($m['period_start'])).' a '.bf_moc_e(empty($m['period_end'])?null:bf_nfcom_date($m['period_end'])).'</strong></td><td>VENCIMENTO<strong>'.bf_moc_e($r['VENCIMENTO']).'</strong></td><td class="moc-total">TOTAL DA NFCom<strong>'.bf_moc_e($r['VTOTAL']).'</strong></td></tr></table>';
        $html.='<section class="moc-identity"><img class="moc-qr" alt="QR Code de consulta da NFCom" src="'.bf_moc_e($qr).'"><div><h2>CONSULTA DA NFCom</h2><p>Consulte pela Chave de Acesso em <a href="'.bf_moc_e($r['qr']).'">'.bf_moc_e(preg_replace('/\?.*$/','',$r['qr'])).'</a></p><p class="moc-key">'.bf_moc_e(implode(' ',str_split($r['CHAVE'],4))).'</p><p><strong>Protocolo de autorização: '.bf_moc_e($r['PROTOCOLO']).'</strong><br>'.bf_moc_e(bf_moc_authorized_at($r)).'</p></div></section>';
        $html.='<section><h2>ITENS DA FATURA E TRIBUTOS POR SERVIÇO</h2><table class="moc-items"><thead><tr><th>Descrição</th><th>UN</th><th>Qtd.</th><th>Unitário R$</th><th>Valor R$</th><th>BC ICMS R$</th><th>ICMS %</th><th>ICMS R$</th><th>PIS R$</th><th>COFINS R$</th></tr></thead><tbody>';
        $taxRows='';$units=array('1'=>'MIN','2'=>'MB','3'=>'GB','4'=>'UN');$hasFcp=false;
        foreach($r['items'] as $item){$negative=strpos($item['MOC_CLASS'] ?? '','5')===0;$value=$item['ITEM_VALOR'];if($negative)$value='-'.$value;$description=$item['ITEM_DESC'].(($item['MOC_RETURN'] ?? null)==='1'?' (Devolução)':'');
            $html.='<tr><td>'.bf_moc_e($description).'</td><td>'.bf_moc_e($units[$item['MOC_UNIT'] ?? ''] ?? $item['MOC_UNIT'] ?? null).'</td><td>'.bf_moc_e($item['ITEM_QTD']).'</td><td>'.bf_moc_e($item['ITEM_UNITARIO']).'</td><td>'.bf_moc_e($value).'</td><td>'.bf_moc_number($item['MOC_BASE_ICMS'] ?? null).'</td><td>'.bf_moc_e($item['ITEM_PERC_ICMS']).'</td><td>'.bf_moc_e($item['ITEM_VALOR_ICMS']).'</td><td>'.bf_moc_number($item['MOC_TAXES']['PIS']['value'] ?? null).'</td><td>'.bf_moc_number($item['MOC_TAXES']['COFINS']['value'] ?? null).'</td></tr>';
            foreach(($item['MOC_TAXES'] ?? array()) as $name=>$tax)$taxRows.='<tr><td>'.bf_moc_e($item['ITEM_NUMERO']).'</td><td>'.bf_moc_e($name).'</td><td>'.bf_moc_number($tax['base']).'</td><td>'.bf_moc_number($tax['rate']).'</td><td>'.bf_moc_number($tax['value']).'</td></tr>';
            if(($item['MOC_VALUE_FCP'] ?? null)!==null){$hasFcp=true;$taxRows.='<tr><td>'.bf_moc_e($item['ITEM_NUMERO']).'</td><td>FCP</td><td>'.bf_moc_number($item['MOC_BASE_ICMS'] ?? null).'</td><td>'.bf_moc_number($item['MOC_RATE_FCP'] ?? null).'</td><td>'.bf_moc_number($item['MOC_VALUE_FCP']).'</td></tr>';}
        }
        $html.='</tbody><tfoot><tr><th colspan="4">TOTAL DA NFCom</th><th>'.bf_moc_e($r['VTOTAL']).'</th><th>'.bf_moc_e($r['BASE_ICMS']).'</th><th>—</th><th>'.bf_moc_e($r['VALOR_ICMS']).'</th><th>'.bf_moc_e($r['VALOR_PIS']).'</th><th>'.bf_moc_e($r['VALOR_COFINS']).'</th></tr></tfoot></table></section>';
        $html.='<div class="moc-columns"><section><h2>TRIBUTOS — DETALHAMENTO DO XML</h2><table class="moc-taxes"><thead><tr><th>Item</th><th>Tributo</th><th>Base R$</th><th>Alíquota %</th><th>Valor R$</th></tr></thead><tbody>'.$taxRows.'</tbody></table><p class="moc-note">— Informação não presente no XML autorizado.'.($hasFcp?' FCP apresentado separadamente.':'').'</p></section><section><h2>TOTAIS DOS TRIBUTOS</h2><p>PIS: '.bf_moc_e($r['VALOR_PIS']).'<br>COFINS: '.bf_moc_e($r['VALOR_COFINS']).'<br>FUST: '.bf_moc_e($r['VALOR_FUST']).'<br>FUNTTEL: '.bf_moc_e($r['VALOR_FUNTTEL']).'</p><h2>RESERVADO AO FISCO</h2><p class="moc-message">'.bf_moc_e($m['fiscal_message'] ?? null).'</p><h2>INFORMAÇÕES COMPLEMENTARES</h2><p class="moc-message">'.bf_moc_e($m['extra_message'] ?? null).'</p></section></div><footer>Fim do DANFE-COM — dados fiscais extraídos do XML autorizado.</footer>';
        $html.=bf_moc_payment($r,$work).'</article>';
    }
    return $html.'</body></html>';
}
