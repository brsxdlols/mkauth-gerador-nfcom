<?php
require_once __DIR__ . '/nfcom_xml_render.php';
require_once __DIR__.'/nfcom_print_config.php';
require_once __DIR__.'/nfcom_moc_render.php';
function bf_nfcom_bundle($link, $uuid) {
    if (!is_string($uuid) || !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/Di', $uuid)) throw new RuntimeException('Identificador de NFCom invalido.');
    static $barcodeColumns=array();$connection=spl_object_hash($link);
    if(!isset($barcodeColumns[$connection])){$columns=$link->query("SHOW COLUMNS FROM sis_lanc LIKE 'codigo_barras'");$barcodeColumns[$connection]=$columns&&$columns->num_rows?'l.codigo_barras':'NULL';}
    $barcodeColumn=$barcodeColumns[$connection];
    $q = $link->prepare('SELECT n.chave,n.status,c.nome,c.email,c.uuid_cliente,l.id AS billing_id,l.valor AS billing_amount,l.datavenc AS billing_due,l.status AS billing_status,' . $barcodeColumn . ' AS billing_barcode FROM sis_nfcom n LEFT JOIN sis_lanc l ON l.uuid_lanc=n.titulo LEFT JOIN sis_cliente c ON c.login=l.login WHERE n.uuid_nfcom=? LIMIT 1');
    $q->bind_param('s', $uuid); $q->execute(); $row = $q->get_result()->fetch_assoc();
    if (!$row || $row['status'] !== 'CONCLUIDO') throw new RuntimeException('NFCom nao concluida ou indisponivel.');
    $key = preg_replace('/\D/', '', $row['chave']);
    if (!preg_match('/^\d{44}$/D', $key)) throw new RuntimeException('Chave da NFCom invalida.');
    $path = rtrim(DIR2CACHE, '/') . '/nfcom/' . $key . '.xml';
    if (!is_readable($path) || filesize($path) > 5 * 1024 * 1024) throw new RuntimeException('XML autorizado indisponivel no cache nativo.');
    $xml = file_get_contents($path);
    $record=bf_nfcom_parse($xml,$key);$record['billing_native']=array('title'=>$row['billing_id'],'amount'=>$row['billing_amount'],'due'=>$row['billing_due'],'status'=>$row['billing_status'],'barcode'=>$row['billing_barcode']);
    return array('record'=>$record, 'xml'=>$xml, 'customer_name'=>(string)($row['nome'] ?? ''), 'customer_email'=>(string)($row['email'] ?? ''), 'customer_uuid'=>(string)($row['uuid_cliente'] ?? ''));
}
function bf_nfcom_workdir() {
    $path = sys_get_temp_dir() . '/bf-nfcom-' . bin2hex(random_bytes(12));
    if (!mkdir($path, 0700)) throw new RuntimeException('Nao foi possivel preparar os documentos.');
    return $path;
}
function bf_nfcom_clean_workdir($path) {
    if ($path === null || dirname($path) !== rtrim(sys_get_temp_dir(), '/') || strpos(basename($path), 'bf-nfcom-') !== 0 || !is_dir($path)) return;
    foreach (glob($path . '/*') as $file) if (is_file($file)) unlink($file);
    rmdir($path);
}
function bf_nfcom_qr_data($record, $work) {
    if ($record['qr'] === null) throw new RuntimeException('QR Code autorizado indisponivel.');
    $native = (defined('DIR2LIBS') ? rtrim(DIR2LIBS,'/') : dirname(__DIR__,3) . '/libs') . '/qrcode/qrcode.php';
    if (is_readable($native) && function_exists('imagecreate')) {
        require_once $native;
        $qr = qrcode::generation($record['qr'], 'png');
        if (substr((string)base64_decode($qr, true), 0, 8) !== "\x89PNG\r\n\x1a\n") throw new RuntimeException('Falha no gerador QR nativo.');
        return 'data:image/png;base64,' . $qr;
    }
    if (!is_executable('/usr/bin/qrencode') || !is_executable('/usr/bin/timeout')) throw new RuntimeException('Gerador QR local indisponivel.');
    file_put_contents($work . '/qr.txt', $record['qr']);
    exec('/usr/bin/timeout 10s /usr/bin/qrencode -t PNG -l M -s 4 -o ' . escapeshellarg($work . '/qr.png') . ' < ' . escapeshellarg($work . '/qr.txt') . ' 2>/dev/null', $output, $status);
    if ($status !== 0 || !is_readable($work . '/qr.png')) throw new RuntimeException('Falha ao gerar QR Code.');
    return 'data:image/png;base64,' . base64_encode(file_get_contents($work . '/qr.png'));
}
function bf_nfcom_print_logo_data() {
    if(!defined('DIR2MKFILES'))return null;
    foreach(array('logo.jpg','logo.png','logo.jpeg') as $name){
        $file=rtrim(DIR2MKFILES,'/').'/'.$name;
        if(!is_file($file)||!is_readable($file)||filesize($file)>2*1024*1024)continue;
        $info=@getimagesize($file);
        if(!$info||!in_array($info['mime'] ?? '',array('image/jpeg','image/png','image/gif'),true))continue;
        return 'data:'.$info['mime'].';base64,'.base64_encode(file_get_contents($file));
    }
    return null;
}
function bf_nfcom_html($records, $work, $layout=null) {
    $layout=bf_nfcom_print_layout_validate($layout ?? bf_nfcom_print_layout_current());
    if($layout==='moc')return bf_nfcom_moc_html($records,$work);
    $top = file_get_contents(__DIR__ . '/print/topo.html'); $note = file_get_contents(__DIR__ . '/print/nota.html');
    $html = $top;$logoData=bf_nfcom_print_logo_data();
    foreach ($records as $record) $html .= bf_nfcom_render($record, $top, $note, bf_nfcom_qr_data($record, $work),$logoData);
    return $html . '</body></html>';
}
function bf_nfcom_pdf_file($records, $work, $layout=null) {
    if (!is_executable('/usr/bin/wkhtmltopdf') || !is_executable('/usr/bin/timeout')) throw new RuntimeException('Gerador PDF local indisponivel.');
    $input = $work . '/document.html'; $pdf = $work . '/document.pdf';
    file_put_contents($input, bf_nfcom_html($records, $work,$layout)); chmod($input, 0600);
    exec('/usr/bin/timeout 60s /usr/bin/wkhtmltopdf --quiet --disable-javascript --disable-local-file-access --print-media-type --page-size A4 ' . escapeshellarg($input) . ' ' . escapeshellarg($pdf) . ' 2>/dev/null', $output, $status);
    if ($status !== 0 || !is_file($pdf) || file_get_contents($pdf, false, null, 0, 5) !== '%PDF-') throw new RuntimeException('Nao foi possivel gerar o DANFE-COM PDF.');
    chmod($pdf, 0600);
    return $pdf;
}
