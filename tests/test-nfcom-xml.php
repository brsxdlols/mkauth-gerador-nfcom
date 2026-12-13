<?php
require __DIR__ . '/../addon/nfcom_xml_render.php';
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$key = str_repeat('1', 44);
$xml = '<nfcomProc xmlns="http://www.portalfiscal.inf.br/nfcom"><NFCom><infNFCom Id="NFCom' . $key . '"><ide><nNF>123</nNF><serie>1</serie><dhEmi>2026-11-27T00:05:31-03:00</dhEmi><tpAmb>1</tpAmb></ide><emit><xNome>EMITENTE HISTORICO</xNome><CNPJ>11111111000111</CNPJ><enderEmit><xLgr>RUA ORIGINAL</xLgr><nro>12</nro></enderEmit></emit><dest><xNome>DESTINATARIO HISTORICO</xNome><CPF>11111111111</CPF><enderDest><xLgr>RUA ANTIGA</xLgr><nro>10</nro></enderDest></dest><det nItem="1"><prod><xProd>SERVICO A</xProd><qFaturada>2.5</qFaturada><vItem>20.00</vItem><vProd>50.00</vProd></prod><imposto><ICMS00><pICMS>18.00</pICMS><vICMS>9.00</vICMS></ICMS00></imposto></det><det nItem="2"><prod><xProd>SERVICO B</xProd><qFaturada>3</qFaturada><vItem>10.00</vItem><vProd>30.00</vProd></prod><imposto><ICMS40/></imposto></det><total><ICMSTot><vBC>80.00</vBC><vICMS>9.00</vICMS></ICMSTot><vPIS>1.00</vPIS><vCOFINS>2.00</vCOFINS><vFUST>0.00</vFUST><vFUNTTEL>0.00</vFUNTTEL><vNF>80.00</vNF></total><gFat><CompetFat>202611</CompetFat><dVencFat>2026-12-26</dVencFat></gFat></infNFCom><infNFComSupl><qrCodNFCom>https://dfe-portal.svrs.rs.gov.br/NFCom/QRCode?chNFCom=' . $key . '&amp;tpAmb=1</qrCodNFCom></infNFComSupl></NFCom><protNFCom><infProt><chNFCom>' . $key . '</chNFCom><nProt>123456789012345</nProt><cStat>100</cStat></infProt></protNFCom></nfcomProc>';
$r = bf_nfcom_parse($xml, $key);
check($r['REF'] === '11/2026', 'Competencia fiscal');
check($r['BASE_ICMS'] === 'R$ 80,00' && $r['VTOTAL'] === 'R$ 80,00', 'Totais do XML');
check($r['CLIENTE_ENDERECO'] === 'RUA ANTIGA, 10', 'Endereco historico');
check($r['VALOR_IBPT'] === null && $r['CLIENTE_EMAIL'] === null, 'Ausencia nao pode virar zero ou cadastro atual');
check(count($r['items']) === 2 && $r['items'][0]['ITEM_QTD'] === '2,500', 'Multiplos servicos e quantidade');
check($r['items'][0]['ITEM_UNITARIO'] === '20,00' && $r['items'][0]['ITEM_VALOR'] === '50,00', 'Unitario diferente do total');
check($r['items'][1]['ITEM_PERC_ICMS'] === null, 'Tributacao sem aliquota nao inventada');
$html = bf_nfcom_render($r, '', file_get_contents(__DIR__ . '/../addon/print/nota.html'), 'data:image/png;base64,AA==');
check(strpos($html, 'RUA ANTIGA') !== false && strpos($html, 'SERVICO B') !== false, 'Renderizacao historica');
check(!preg_match('/\{[A-Z_]+\}/', $html), 'Nenhum marcador pendente');
check(strpos($html, 'Não informado no XML') !== false, 'Ausencia explicita');
$logo='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII=';
$withLogo=bf_nfcom_render($r,'',file_get_contents(__DIR__.'/../addon/print/nota.html'),'data:image/png;base64,AA==',$logo);
check(strpos($withLogo,'class="bf-provider-logo"')!==false&&strpos($withLogo,'src="'.$logo.'"')!==false,'Logo incorporada como imagem sem alterar dados fiscais');
check(strpos($html,'class="bf-provider-logo"')===false,'Sem logo nao cria imagem quebrada');
$rejected=false;try{bf_nfcom_render($r,'',file_get_contents(__DIR__.'/../addon/print/nota.html'),'data:image/png;base64,AA==','https://externo.example/logo.png');}catch(RuntimeException $e){$rejected=true;}check($rejected,'Logo nao pode carregar URL externa');
check(bf_nfcom_decimal('0.00') === '0,00', 'Zero autorizado preservado');
check(bf_nfcom_decimal('1.12345678') === '1,12345678', 'Precisao autorizada preservada');
$bad = array(str_replace('>100<', '>101<', $xml), str_replace('202611', '202613', $xml), str_replace('NFCom' . $key . '"', 'NFCom' . str_repeat('2',44) . '"', $xml), str_replace('http://www.portalfiscal.inf.br/nfcom', 'urn:invalid', $xml), '<!DOCTYPE x [<!ENTITY x SYSTEM "file:///etc/passwd">]>' . $xml, str_replace('tpAmb=1', 'tpAmb=2', $xml));
foreach ($bad as $input) {
    $rejected = false;
    try { bf_nfcom_parse($input, $key); } catch (RuntimeException $e) { $rejected = true; }
    check($rejected, 'XML inconsistente deve interromper impressao');
}
$other = bf_nfcom_parse(str_replace('<nNF>123</nNF>', '<nNF>456</nNF>', $xml), $key);
check($r['NUMERO'] === '123' && $other['NUMERO'] === '456', 'Registros independentes no lote');
echo "OK: competencia, endereco historico, multiplos itens, precisao, tributos ausentes, lote, namespace, chave, autorizacao, QR e XXE.\n";
