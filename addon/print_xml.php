<?php
/* Use the native administrative gate. Never synthesize an operator/session. */
$admin = dirname(__DIR__, 2);
require_once dirname($admin) . '/include/configure.php';
require_once dirname($admin) . '/include/conexao.php';
require $admin . '/sessao_admin.hhvm';
require_once __DIR__ . '/nfcom_document_service.php';
require_once __DIR__ . '/nfcom_document_view.php';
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
    $work = bf_nfcom_workdir();
    $records = array();
    foreach ($ids as $id) $records[] = bf_nfcom_bundle($LOADMYSQL, $id)['record'];
    if (($_POST['download'] ?? '') === '1' || ($_POST['print'] ?? '') === '1') {
        $output = bf_nfcom_pdf_file($records, $work);
        header('Content-Type: application/pdf');
        $disposition = (($_POST['download'] ?? '') === '1') ? 'attachment' : 'inline';
        header('Content-Disposition: ' . $disposition . '; filename="DANFE-COM-' . (count($records) === 1 ? $records[0]['NUMERO'] : 'lote') . '.pdf"');
        readfile($output);
    } else {
        $html = bf_nfcom_html($records, $work);
        header('Content-Type: text/html; charset=UTF-8');
        echo bf_nfcom_document_view($html,($_POST['embedded'] ?? '')==='1',($_POST['print'] ?? '')==='1');
    }
} catch (Throwable $e) {
    http_response_code(422);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<h1>Impressão não gerada</h1><p>' . bf_nfcom_escape($e->getMessage()) . '</p><p>Nenhuma nota foi cancelada, reemitida ou alterada.</p>';
} finally {
    bf_nfcom_clean_workdir($work);
}
