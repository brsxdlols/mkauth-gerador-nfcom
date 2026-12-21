<?php
function bf_nfcom_document_view($html,$embedded=false){
    $style=file_get_contents(__DIR__.'/print/document-view.css');
    $html=str_replace('</head>','<style>'.$style.'</style></head>',$html);
    $toolbar=$embedded?'':'<div class="vps-document-toolbar"><div><strong>DANFE-COM</strong><span>Dados do XML autorizado</span></div><div><button type="button" onclick="window.print()">Imprimir documento</button><button type="button" class="secondary" onclick="window.close()">Fechar</button></div></div>';
    return preg_replace('/<body\b([^>]*)>/i','<body$1 class="vps-document-view'.($embedded?' vps-document-embedded':'').'">'.$toolbar,$html,1);
}
