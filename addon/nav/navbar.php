<?php
$current_page=basename($_SERVER['PHP_SELF']);
$vpsPages=array(
 'index.hhvm'=>array('01','Gerar','Gerar NFCom','Selecione os títulos e prepare as notas.'),
 'processar_2.hhvm'=>array('02','Validar','Validar NFCom','Confira o processamento e acompanhe a autorização.'),
 'nfcom_concluidas.hhvm'=>array('03','Concluídas','NFCom concluídas','Visualize, imprima, baixe e envie os documentos autorizados.'),
 'nfcom_pagina.hhvm'=>array('04','Rejeitadas e canceladas','Rejeitadas e canceladas','Consulte o retorno fiscal e os documentos desta etapa.'),
 'dici_mensal.php'=>array('D','DICI mensal','DICI mensal','Prepare e consulte os arquivos mensais.'),
 'trimestral.php'=>array('P','PPP trimestral','PPP trimestral','Prepare os dados de referência do período.'),
 'ativarnfdici.php'=>array('A','Ativar DICI/NF','Ativação fiscal','Organize a marcação de clientes para os relatórios.'),
 'demo.php'=>array('?','Guia NFCom','Guia NFCom','Orientações para a operação fiscal.'));
$vpsActive=$vpsPages[$current_page] ?? $vpsPages['nfcom_concluidas.hhvm'];
if($current_page==='nfcom_concluidas_2.hhvm'){$vpsActive=$vpsPages['nfcom_concluidas.hhvm'];$current_page='nfcom_concluidas.hhvm';}
?>
<link rel="stylesheet" href="nfcom_workspace.css?v=2.2.0">
<section class="vps-workspace-head" aria-label="NFCom e DICI">
 <div class="vps-workspace-brand"><span class="vps-cloud-mark" aria-hidden="true">V</span><div><span class="vps-eyebrow">VPSCLOUD · NFCom e DICI</span><h1><?=htmlspecialchars($vpsActive[2],ENT_QUOTES,'UTF-8')?></h1><p><?=htmlspecialchars($vpsActive[3],ENT_QUOTES,'UTF-8')?></p></div></div>
 <div class="vps-header-actions"><span class="vps-version">v<?=htmlspecialchars($Manifest->version ?? '2.2.0',ENT_QUOTES,'UTF-8')?></span><a class="vps-button vps-model-link" href="nfcom_print_settings.php">Modelo DANFE-COM</a></div>
</section>
<nav class="vps-workspace-nav" aria-label="Etapas fiscais">
 <?php foreach($vpsPages as $path=>$page): ?><a href="<?=$path?>" <?=($path===$current_page)?'aria-current="page"':''?>><span aria-hidden="true"><?=$page[0]?></span><?=htmlspecialchars($page[1],ENT_QUOTES,'UTF-8')?></a><?php endforeach; ?>
 <a href="#" onclick="abrirGuiaAnatel(); return false;"><span aria-hidden="true">↗</span>Envio à ANATEL</a>
</nav>
<script src="nfcom_workspace.js?v=2.2.0" defer></script>
<?php include __DIR__.'/anatel_guide.php'; ?>
