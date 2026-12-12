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
    if (!$countResult) throw new RuntimeException('Não foi possível contar as notas.');
    $count = (int)mysqli_fetch_assoc($countResult)['total'];
    $pages = max(1, (int)ceil($count / $size)); $page = min($page, $pages);
    $result = mysqli_query($link, $sql . ' LIMIT ' . $size . ' OFFSET ' . (($page - 1) * $size));
    if (!$result) throw new RuntimeException('Não foi possível carregar a página de notas.');
    $ids = array();
    while ($row = mysqli_fetch_assoc($result)) $ids[] = (int)$row[$idField];
    if (mysqli_num_rows($result)) mysqli_data_seek($result, 0);
    $extras = array();
    if ($ids) {
        $q = mysqli_query($link, 'SELECT idlanc,tipo,SUM(valor) AS total_valor FROM sis_mlanc WHERE idlanc IN (' . implode(',', array_unique($ids)) . ') GROUP BY idlanc,tipo');
        if (!$q) throw new RuntimeException('Não foi possível consultar os adicionais da página.');
        while ($row = mysqli_fetch_assoc($q)) {
            $id = $row['idlanc'];
            $extras[$id] = ($extras[$id] ?? 0) + (strtolower(trim($row['tipo'])) === 'desconto' ? -1 : 1) * (float)$row['total_valor'];
        }
    }
    return array($result, $extras, array('page'=>$page, 'pages'=>$pages, 'size'=>$size, 'count'=>$count));
}
function bf_nfcom_pagination($meta) {
    $escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
    $page = (int)$meta['page']; $pages = (int)$meta['pages'];
    $filters = array();
    foreach (array('mes','ano','busca','status','status_nfcom','por_pagina') as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) $filters[$key] = $_GET[$key];
    }
    $url = function ($target) use ($filters, $escape) {
        $values = $filters; $values['pagina'] = $target;
        return '?' . $escape(http_build_query($values));
    };
    $link = function ($label, $target, $disabled = false, $active = false) use ($url) {
        $class = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
        echo '<li class="' . $class . '">';
        if ($disabled || $active) echo '<span class="page-link"' . ($active ? ' aria-current="page"' : ' aria-disabled="true"') . '>' . $label . '</span>';
        else echo '<a class="page-link" href="' . $url($target) . '">' . $label . '</a>';
        echo '</li>';
    };
    echo '<nav class="no_print container-fluid py-3 mt-3 border-top" aria-label="P&#225;ginas de NFCom">';
    echo '<div class="text-center text-muted mb-2">P&#225;gina <strong>' . $page . '</strong> de ' . $pages . ' &bull; ' . (int)$meta['count'] . ' registros no filtro &bull; at&#233; ' . (int)$meta['size'] . ' por p&#225;gina.</div>';
    echo '<ul class="pagination justify-content-center flex-wrap mb-2">';
    $link('Primeira', 1, $page <= 1);
    $link('Anterior', max(1, $page - 1), $page <= 1);
    for ($number = max(1, $page - 2); $number <= min($pages, $page + 2); $number++) $link((string)$number, $number, false, $number === $page);
    $link('Pr&#243;xima', min($pages, $page + 1), $page >= $pages);
    $link('&#218;ltima', $pages, $page >= $pages);
    echo '</ul><form method="get" class="d-flex justify-content-center align-items-center gap-2 flex-wrap mb-2">';
    foreach ($filters as $key=>$value) echo '<input type="hidden" name="' . $escape($key) . '" value="' . $escape($value) . '">';
    echo '<label for="bf-nfcom-go-page" class="mb-0">Ir para a p&#225;gina</label><input id="bf-nfcom-go-page" class="form-control form-control-sm" style="width:90px" type="number" name="pagina" min="1" max="' . $pages . '" value="' . $page . '" required><button class="btn btn-primary btn-sm" type="submit">Ir</button></form>';
    echo '<div class="text-center text-muted small">Totais e sele&#231;&#227;o em lote correspondem somente &#224; p&#225;gina atual.</div></nav>';
}
