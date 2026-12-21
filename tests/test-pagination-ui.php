<?php
require __DIR__ . '/../addon/nfcom_pagination.php';
function assert_ui($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$_GET = array('mes'=>'12','ano'=>'2026','busca'=>'A & B <teste>','status'=>'pago','status_nfcom'=>'CANCELADO');
foreach (array(1,3,6) as $page) {
    ob_start();
    bf_nfcom_pagination(array('page'=>$page,'pages'=>6,'size'=>50,'count'=>279));
    $html = ob_get_clean();
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
    assert_ui(strpos($text, "P\u{00e1}gina " . $page . ' de 6') !== false, 'Acento correto em pagina');
    assert_ui(strpos($text, "Pr\u{00f3}xima") !== false && strpos($text, "\u{00da}ltima") !== false, 'Rotulos corretos');
    assert_ui(strpos($text, "\u{00c3}\u{00a1}") === false, 'Sem codificacao duplicada');
    assert_ui(substr_count($html, '<form ') === 1 && substr_count($html, '</form>') === 1, 'Formulario de salto completo');
    assert_ui(strpos($html, 'name="pagina" min="1" max="6"') !== false, 'Limites do salto de pagina');
    assert_ui(strpos($html, 'name="busca" value="A &amp; B &lt;teste&gt;"') !== false, 'Filtros escapados e preservados');
    assert_ui(strpos($html, 'name="status_nfcom" value="CANCELADO"') !== false, 'Filtro de status fiscal preservado');
    if ($page === 1) assert_ui(strpos($html, 'aria-disabled="true">Anterior') !== false, 'Anterior inativo na primeira pagina');
    if ($page === 6) assert_ui(strpos($html, 'aria-disabled="true">Pr&#243;xima') !== false, 'Proxima inativa na ultima pagina');
}
foreach (array('index.hhvm','nfcom_concluidas.hhvm','nfcom_concluidas_2.hhvm','nfcom_pagina.hhvm','processar_2.hhvm') as $file) {
    $source = file_get_contents(__DIR__ . '/../addon/' . $file);
    assert_ui(substr_count($source, 'bf_nfcom_pagination($bfPage)') === 1, 'Uma navegacao por tela');
    $position = strpos($source, 'bf_nfcom_pagination($bfPage)');
    assert_ui($position > strrpos($source, '</form>'), 'Navegacao apos o formulario de selecao');
    assert_ui($position > strpos($source, '</table>'), 'Navegacao apos a tabela');
}
echo "OK: caracteres, limites, filtros, salto e navegacao no final das cinco listagens.\n";
