<?php
function bf_nfcom_document_view($html,$embedded=false,$print=false){
    $style=file_get_contents(__DIR__.'/print/document-view.css');
    $html=str_replace('</head>','<meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$style.'</style><script src="nfcom_document_view.js?v=2.2.2" defer></script></head>',$html);
    $toolbar=$embedded?'':'<div class="vps-document-toolbar"><div><strong>DANFE-COM</strong><span>Dados do XML autorizado</span></div><div><button type="button" onclick="window.print()">Imprimir documento</button><button type="button" class="secondary" onclick="window.close()">Fechar</button></div></div>';
    $html=preg_replace('/<body\b([^>]*)>/i','<body$1 class="vps-document-view'.($embedded?' vps-document-embedded':'').'" data-print="'.($print?'1':'0').'">'.$toolbar.'<div class="vps-paper-fit"><div class="vps-paper">',$html,1);
    return str_replace('</body>','</div></div></body>',$html);
}
