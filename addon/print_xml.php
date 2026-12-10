<?php
/* Use the native administrative gate. Never synthesize an operator/session. */
$admin = dirname(__DIR__, 2);
require_once dirname($admin) . '/include/configure.php';
require_once dirname($admin) . '/include/conexao.php';
require $admin . '/sessao_admin.hhvm';
require_once __DIR__ . '/nfcom_xml_render.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
$work = null;
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Use os botões da listagem de NFCom.'); }
    $ids = $_POST['nfcom'] ?? array();
    if (!is_array($ids)) throw new RuntimeException('Seleção inválida.');
    $ids = array_values(array_unique($ids, SORT_REGULAR));
    if (!$ids || count($ids) > 50 || !empty($_POST['check2All'])) throw new RuntimeException('Selecione entre 1 e 50 notas da página atual.');
    foreach ($ids as $id) if (!is_string($id) || !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/Di', $id)) throw new RuntimeException('Identificador de NFCom inválido.');
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $work = sys_get_temp_dir() . '/bf-nfcom-' . bin2hex(random_bytes(12));
    if (!mkdir($work, 0700)) throw new RuntimeException('Não foi possível preparar a impressão.');
    $records = array();
    $query = $LOADMYSQL->prepare('SELECT chave,status FROM sis_nfcom WHERE uuid_nfcom=? LIMIT 1');
    foreach ($ids as $id) {
        $query->bind_param('s', $id); $query->execute(); $row = $query->get_result()->fetch_assoc();
        if (!$row || $row['status'] !== 'CONCLUIDO') throw new RuntimeException('A seleção contém nota não concluída ou indisponível.');
        $key = preg_replace('/\D/', '', $row['chave']);
        if (!preg_match('/^\d{44}$/D', $key)) throw new RuntimeException('Chave inválida na seleção.');
        $file = rtrim(DIR2CACHE, '/') . '/nfcom/' . $key . '.xml';
        if (!is_readable($file) || filesize($file) > 5 * 1024 * 1024) throw new RuntimeException('XML autorizado não está disponível no cache nativo. Nenhum valor cadastral será utilizado.');
        $records[] = bf_nfcom_parse(file_get_contents($file), $key);
    }
    $top = file_get_contents(__DIR__ . '/print/topo.html');
    $nota = file_get_contents(__DIR__ . '/print/nota.html');
    $html = $top;
    foreach ($records as $index=>$record) {
        if ($record['qr'] === null) throw new RuntimeException('QR Code autorizado indisponível.');
        $input = $work . '/qr.txt'; $output = $work . '/qr.png';
        $nativeQr = dirname($admin) . '/libs/qrcode/qrcode.php';
        if (is_readable($nativeQr) && function_exists('imagecreate')) {
            require_once $nativeQr;
            $qr = qrcode::generation($record['qr'], 'png');
            if (substr((string)base64_decode($qr, true), 0, 8) !== "\x89PNG\r\n\x1a\n") throw new RuntimeException('Falha no gerador QR nativo.');
        } else {
            if (!is_executable('/usr/bin/qrencode') || !is_executable('/usr/bin/timeout')) throw new RuntimeException('Gerador QR local indisponível.');
            file_put_contents($input, $record['qr']);
            $command = '/usr/bin/timeout 10s /usr/bin/qrencode -t PNG -l M -s 4 -o ' . escapeshellarg($output) . ' < ' . escapeshellarg($input);
            exec($command . ' 2>/dev/null', $ignored, $status);
            if ($status !== 0 || !is_readable($output)) throw new RuntimeException('Falha ao gerar o QR Code local.');
            $qr = base64_encode(file_get_contents($output));
        }
        $html .= bf_nfcom_render($record, $top, $nota, 'data:image/png;base64,' . $qr);
    }
    $html .= '</body></html>';
    if (($_POST['download'] ?? '') === '1') {
        if (!is_executable('/usr/bin/wkhtmltopdf') || !is_executable('/usr/bin/timeout')) throw new RuntimeException('Gerador PDF local indisponível.');
        $input = $work . '/document.html'; $output = $work . '/document.pdf';
        file_put_contents($input, $html);
        $command = '/usr/bin/timeout 60s /usr/bin/wkhtmltopdf --quiet --disable-javascript --disable-local-file-access --print-media-type --page-size A4 ' . escapeshellarg($input) . ' ' . escapeshellarg($output);
        exec($command . ' 2>/dev/null', $ignored, $status);
        if ($status !== 0 || !is_readable($output) || file_get_contents($output, false, null, 0, 5) !== '%PDF-') throw new RuntimeException('Não foi possível gerar o DANFE-COM PDF.');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="DANFE-COM-' . (count($records) === 1 ? $records[0]['NUMERO'] : 'lote') . '.pdf"');
        readfile($output);
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        echo str_replace('<body>', '<body><div class="bf-toolbar"><button onclick="window.print()">Imprimir</button><span>DANFE-COM conferido com o XML autorizado. Para baixar o PDF, use Baixar PDF na listagem.</span></div>', $html);
    }
} catch (Throwable $e) {
    http_response_code(422);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<h1>Impressão não gerada</h1><p>' . bf_nfcom_escape($e->getMessage()) . '</p><p>Nenhuma nota foi cancelada, reemitida ou alterada.</p>';
} finally {
    if ($work !== null && is_dir($work)) {
        foreach (glob($work . '/*') as $file) if (is_file($file)) unlink($file);
        rmdir($work);
    }
}
