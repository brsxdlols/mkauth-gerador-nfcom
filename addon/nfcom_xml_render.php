<?php
/* DANFE-COM XML renderer. Read-only: no database, network or fiscal mutation. */
const BF_NFCOM_NS = 'http://www.portalfiscal.inf.br/nfcom';
function bf_nfcom_value(DOMXPath $xp, $node, $path) {
    $query = implode('/', array_map(function ($part) { return 'n:' . $part; }, explode('/', $path)));
    $nodes = $xp->query($query, $node);
    return $nodes && $nodes->length ? trim($nodes->item(0)->textContent) : null;
}
function bf_nfcom_decimal($value, $places = 2) {
    if ($value === null || $value === '') return 'Não informado no XML';
    if (!preg_match('/^\d+(?:\.\d+)?$/D', $value)) throw new RuntimeException('Valor decimal inválido no XML.');
    // Display the authorized decimal; never calculate taxes from rates or current settings.
    $parts = explode('.', $value, 2);
    $fraction = isset($parts[1]) ? $parts[1] : '';
    $digits = max($places, strlen(rtrim($fraction, '0')));
    $integer = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $parts[0]);
    return $integer . ($digits ? ',' . str_pad(substr($fraction, 0, $digits), $digits, '0') : '');
}
function bf_nfcom_date($value, $time = false) {
    if ($value === null) return 'Não informado no XML';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}:\d{2}(?:[+-]\d{2}:\d{2}|Z))?$/D', $value)) throw new RuntimeException('Data inválida no XML.');
    $date = new DateTimeImmutable($value);
    return $date->format($time ? 'd/m/Y H:i:s P' : 'd/m/Y');
}
function bf_nfcom_parse($xml, $expectedKey = null) {
    if (strlen($xml) > 5 * 1024 * 1024 || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) throw new RuntimeException('XML não permitido.');
    $doc = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    $ok = $doc->loadXML($xml, LIBXML_NONET);
    libxml_clear_errors(); libxml_use_internal_errors($old);
    if (!$ok || !$doc->documentElement || $doc->documentElement->localName !== 'nfcomProc' || $doc->documentElement->namespaceURI !== BF_NFCOM_NS) throw new RuntimeException('XML autorizado NFCom indisponível.');
    $xp = new DOMXPath($doc); $xp->registerNamespace('n', BF_NFCOM_NS);
    $inf = $xp->query('/n:nfcomProc/n:NFCom/n:infNFCom')->item(0);
    $prot = $xp->query('/n:nfcomProc/n:protNFCom/n:infProt')->item(0);
    if (!$inf || !$prot) throw new RuntimeException('XML sem informação ou protocolo de autorização.');
    $key = bf_nfcom_value($xp, $prot, 'chNFCom');
    $protocol = bf_nfcom_value($xp, $prot, 'nProt');
    if (!preg_match('/^\d{44}$/D', (string)$key) || $inf->getAttribute('Id') !== 'NFCom' . $key || ($expectedKey !== null && $key !== $expectedKey) || bf_nfcom_value($xp, $prot, 'cStat') !== '100' || !preg_match('/^\d{10,20}$/D', (string)$protocol)) throw new RuntimeException('Chave ou autorização inconsistente no XML.');
    $get = function ($path) use ($xp, $inf) { return bf_nfcom_value($xp, $inf, $path); };
    $compet = $get('gFat/CompetFat');
    if ($compet !== null && !preg_match('/^\d{4}(?:0[1-9]|1[0-2])$/D', $compet)) throw new RuntimeException('Competência fiscal inválida.');
    $out = array('CHAVE' => $key, 'PROTOCOLO' => $protocol, 'NUMERO' => $get('ide/nNF'), 'SERIE' => $get('ide/serie'),
        'EMISSAO' => bf_nfcom_date($get('ide/dhEmi'), true), 'REF' => $compet === null ? null : substr($compet, 4, 2) . '/' . substr($compet, 0, 4),
        'VENCIMENTO' => bf_nfcom_date($get('gFat/dVencFat')), 'AMBIENTE' => $get('ide/tpAmb'), 'items' => array(), 'moc'=>array());
    foreach(array('subscriber'=>'assinante/iCodAssinante','contract'=>'assinante/nContrato','phone'=>'assinante/NroTermPrinc','period_start'=>'gFat/dPerUsoIni','period_end'=>'gFat/dPerUsoFim','barcode'=>'gFat/codBarras','pix'=>'gFat/gPIX/urlQRCodePIX','fiscal_message'=>'infAdic/infAdFisco','extra_message'=>'infAdic/infCpl') as $name=>$path)$out['moc'][$name]=$get($path);
    $out['moc']['authorized_at']=bf_nfcom_value($xp,$prot,'dhRecbto');
    if (!preg_match('/^\d{1,9}$/D', (string)$out['NUMERO']) || !preg_match('/^\d{1,3}$/D', (string)$out['SERIE']) || !in_array($out['AMBIENTE'], array('1','2'), true)) throw new RuntimeException('Identificação fiscal inválida no XML.');
    foreach (array('BASE_ICMS'=>'ICMSTot/vBC','VALOR_ICMS'=>'ICMSTot/vICMS','VALOR_PIS'=>'vPIS','VALOR_COFINS'=>'vCOFINS','VALOR_FUST'=>'vFUST','VALOR_FUNTTEL'=>'vFUNTTEL','VALOR_IBPT'=>'vTotTrib','VTOTAL'=>'vNF') as $field=>$path) {
        $v = $get('total/' . $path); $out[$field] = $v === null ? null : 'R$ ' . bf_nfcom_decimal($v);
    }
    foreach (array('emit'=>'PROVEDOR', 'dest'=>'CLIENTE_') as $tag=>$prefix) {
        $address = $tag === 'emit' ? 'enderEmit' : 'enderDest';
        $base = $tag . '/';
        $out[$prefix . ($tag === 'emit' ? 'RAZAO' : 'NOME')] = $get($base . 'xNome');
        if ($tag === 'emit') $out['PROVEDORNOME'] = $get($base . 'xFant') ?: $get($base . 'xNome');
        $out[$prefix . ($tag === 'emit' ? 'CNPJ' : 'CPF')] = $get($base . 'CNPJ') ?: $get($base . 'CPF');
        $out[$prefix . 'IE'] = $get($base . 'IE');
        $street = $get($base . $address . '/xLgr'); $number = $get($base . $address . '/nro');
        $out[$prefix . 'ENDERECO'] = $street === null ? null : $street . ($number === null ? '' : ', ' . $number);
        foreach (array('BAIRRO'=>'xBairro','CIDADE'=>'xMun','ESTADO'=>'UF','CEP'=>'CEP','COMPLEMENTO'=>'xCpl','TELEFONE'=>'fone') as $field=>$xmlTag) $out[$prefix . $field] = $get($base . $address . '/' . $xmlTag);
        $out[$prefix . 'EMAIL'] = $get($base . 'email');
    }
    foreach ($xp->query('n:det', $inf) as $det) {
        $v = function ($path) use ($xp, $det) { return bf_nfcom_value($xp, $det, $path); };
        $row = array('ITEM_NUMERO'=>$det->getAttribute('nItem'), 'ITEM_DESC'=>$v('prod/xProd'), 'ITEM_QTD'=>bf_nfcom_decimal($v('prod/qFaturada'), 3), 'ITEM_UNITARIO'=>bf_nfcom_decimal($v('prod/vItem')), 'ITEM_VALOR'=>bf_nfcom_decimal($v('prod/vProd')));
        $groups = $xp->query('n:imposto/*[namespace-uri()="' . BF_NFCOM_NS . '" and starts-with(local-name(),"ICMS")]', $det);
        $group = $groups->length === 1 ? $groups->item(0) : null;
        $rate = $group ? bf_nfcom_value($xp, $group, 'pICMS') : null;
        $tax = $group ? bf_nfcom_value($xp, $group, 'vICMS') : null;
        $row['ITEM_PERC_ICMS'] = $rate === null ? null : bf_nfcom_decimal($rate);
        $row['ITEM_VALOR_ICMS'] = $tax === null ? null : bf_nfcom_decimal($tax);
        $row['MOC_UNIT']=$v('prod/uMed');$row['MOC_CLASS']=$v('prod/cClass');$row['MOC_RETURN']=$v('prod/indDevolucao');
        $row['MOC_BASE_ICMS']=$group?bf_nfcom_value($xp,$group,'vBC'):null;
        $row['MOC_RATE_FCP']=$group?bf_nfcom_value($xp,$group,'pFCP'):null;$row['MOC_VALUE_FCP']=$group?bf_nfcom_value($xp,$group,'vFCP'):null;
        $row['MOC_DISCOUNT']=$v('prod/vDesc');$row['MOC_VALUE_RAW']=$v('prod/vProd');$row['MOC_TAXES']=array();
        foreach(array('PIS','COFINS','FUST','FUNTTEL') as $tax)$row['MOC_TAXES'][$tax]=array('base'=>$v('imposto/'.$tax.'/vBC'),'rate'=>$v('imposto/'.$tax.'/p'.$tax),'value'=>$v('imposto/'.$tax.'/v'.$tax));
        $out['items'][] = $row;
    }
    if (!$out['items']) throw new RuntimeException('XML sem itens de serviço.');
    $qrNode = $xp->query('/n:nfcomProc/n:NFCom/n:infNFComSupl/n:qrCodNFCom')->item(0);
    $out['qr'] = $qrNode ? trim($qrNode->textContent) : null;
    if ($out['qr'] !== null) {
        $parts = parse_url($out['qr']); $query = array();
        if (isset($parts['query'])) parse_str($parts['query'], $query);
        if (!isset($parts['scheme'], $parts['host']) || $parts['scheme'] !== 'https' || ($query['chNFCom'] ?? '') !== $key || (isset($query['tpAmb']) && $query['tpAmb'] !== $out['AMBIENTE'])) throw new RuntimeException('QR Code inconsistente com o XML.');
    }
    return $out;
}
function bf_nfcom_escape($value) { return htmlspecialchars($value === null || $value === '' ? 'Não informado no XML' : (string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function bf_nfcom_render($record, $top, $template, $qrData, $logoData=null) {
    if (empty($record['CLIENTE_COMPLEMENTO'])) $template = str_replace('{CLIENTE_COMPLEMENTO}', '', $template);
    if (!preg_match('/<!-- BEGIN BLOCK_ITENS -->(.*?)<!-- END BLOCK_ITENS -->/s', $template, $match)) throw new RuntimeException('Layout XML sem bloco de itens.');
    $rowTemplate = preg_replace('/<!-- (?:BEGIN|END) BLOCK_DADOSITENS -->/', '', $match[1]);
    $items = '';
    foreach ($record['items'] as $row) {
        $items .= preg_replace_callback('/\{([A-Z_]+)\}/', function ($m) use ($row) { return bf_nfcom_escape($row[$m[1]] ?? null); }, $rowTemplate);
    }
    $template = str_replace($match[0], $items, $template);
    $template = preg_replace('/<!-- BEGIN BLOCK_UNCONCLUIDA -->.*?<!-- END BLOCK_UNCONCLUIDA -->/s', '', $template);
    $record['CONSULTAQRCODE'] = $qrData;
    $record['CHAVE'] = implode(' ', str_split($record['CHAVE'], 4));
    $logoHtml='';
    if($logoData!==null && $logoData!==''){
        if(!is_string($logoData)||strlen($logoData)>3*1024*1024||!preg_match('/^data:image\/(?:png|jpeg|gif);base64,[A-Za-z0-9+\/=]+$/D',$logoData))throw new RuntimeException('Logo de impressao invalida.');
        $logoHtml='<img class="bf-provider-logo" src="'.htmlspecialchars($logoData,ENT_QUOTES,'UTF-8').'" alt="Logo do provedor">';
    }
    $template=str_replace('{PROVEDORLOGO}',$logoHtml,$template);
    $template = preg_replace_callback('/\{([A-Z_]+)\}/', function ($m) use ($record) { return bf_nfcom_escape($record[$m[1]] ?? null); }, $template);
    $template = str_replace('id="chave-formatada"', 'class="chave-formatada"', $template);
    $warning = $record['AMBIENTE'] === '2' ? '<div class="bf-warning">HOMOLOGAÇÃO — SEM VALOR FISCAL</div>' : '';
    return $warning . $template;
}
