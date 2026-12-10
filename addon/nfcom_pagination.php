<?php
function bf_nfcom_input($name, $default) {
    $value = $_GET[$name] ?? $default;
    return is_string($value) ? $value : $default;
}
function bf_nfcom_prepare_filters($link) {
    $_GET['mes'] = bf_nfcom_input('mes', date('m'));
    $_GET['ano'] = bf_nfcom_input('ano', date('Y'));
    if (!preg_match('/^(?:0?[1-9]|1[0-2])$/D', $_GET['mes'])) $_GET['mes'] = date('m');
    if (!preg_match('/^20\d{2}$/D', $_GET['ano'])) $_GET['ano'] = date('Y');
    $_GET['busca'] = substr(bf_nfcom_input('busca', ''), 0, 120);
    $_GET['status'] = bf_nfcom_input('status', '%');
    if (!in_array($_GET['status'], array('%','aberto','pago','cancelado','vencido'), true)) $_GET['status'] = '%';
}
function bf_nfcom_page_query($link, $sql, $idField) {
    $size = (int)bf_nfcom_input('por_pagina', '50');
    if (!in_array($size, array(25, 50), true)) $size = 50;
    $page = max(1, min(1000000, (int)bf_nfcom_input('pagina', '1')));
    $base = preg_replace('/ORDER BY[\s\S]*$/i', '', trim($sql));
    $countSql = preg_replace('/^SELECT[\s\S]*?\bFROM\s/i', 'SELECT COUNT(*) AS total FROM ', $base, 1);
    $countResult = mysqli_query($link, $countSql);
    if (!$countResult) throw new RuntimeException('NÃ£o foi possÃ­vel contar as notas.');
    $count = (int)mysqli_fetch_assoc($countResult)['total'];
    $pages = max(1, (int)ceil($count / $size)); $page = min($page, $pages);
    $result = mysqli_query($link, $sql . ' LIMIT ' . $size . ' OFFSET ' . (($page - 1) * $size));
    if (!$result) throw new RuntimeException('NÃ£o foi possÃ­vel carregar a pÃ¡gina de notas.');
    $ids = array();
    while ($row = mysqli_fetch_assoc($result)) $ids[] = (int)$row[$idField];
    if (mysqli_num_rows($result)) mysqli_data_seek($result, 0);
    $extras = array();
    if ($ids) {
        $q = mysqli_query($link, 'SELECT idlanc,tipo,SUM(valor) AS total_valor FROM sis_mlanc WHERE idlanc IN (' . implode(',', array_unique($ids)) . ') GROUP BY idlanc,tipo');
        if (!$q) throw new RuntimeException('NÃ£o foi possÃ­vel consultar os adicionais da pÃ¡gina.');
        while ($row = mysqli_fetch_assoc($q)) {
            $id = $row['idlanc'];
            $extras[$id] = ($extras[$id] ?? 0) + (strtolower(trim($row['tipo'])) === 'desconto' ? -1 : 1) * (float)$row['total_valor'];
        }
    }
    return array($result, $extras, array('page'=>$page, 'pages'=>$pages, 'size'=>$size, 'count'=>$count));
}
function bf_nfcom_pagination($meta) {
    $escape = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
    echo '<nav class="no_print" aria-label="PÃ¡ginas de NFCom" style="padding:12px;text-align:center">';
    echo 'PÃ¡gina ' . $meta['page'] . ' de ' . $meta['pages'] . ' â€¢ ' . $meta['count'] . ' registros no filtro â€¢ atÃ© ' . $meta['size'] . ' por pÃ¡gina. Totais e seleÃ§Ã£o em lote referem-se Ã  pÃ¡gina atual. ';
    $filters = array();
    foreach (array('mes','ano','busca','status','status_nfcom','por_pagina') as $key) if (isset($_GET[$key]) && is_string($_GET[$key])) $filters[$key] = $_GET[$key];
    foreach (array('Anterior'=>max(1,$meta['page']-1), 'PrÃ³xima'=>min($meta['pages'],$meta['page']+1)) as $label=>$page) {
        $filters['pagina'] = $page;
        echo '<a style="margin:0 10px" href="?' . $escape(http_build_query($filters)) . '">' . $label . '</a>';
    }
    echo '</nav>';
}
