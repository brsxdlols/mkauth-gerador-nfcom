# Modelo opcional de DANFE-COM — 2.0.0

Referências lidas em 13/12/2026:
- MOC Visão Geral, CONFAZ: https://www.confaz.fazenda.gov.br/legislacao/arquivo-manuais/visao-geral-moc-nfcom.pdf
- Anexo II, especificações do DANFE-COM: https://www.confaz.fazenda.gov.br/legislacao/arquivo-manuais/a12-moc-danfe-nfcom-anexo-v.pdf
- Página de apoio técnico: https://moc.sped.fazenda.pr.gov.br/NFCom/DANFECOM.html

O MOC Visão Geral remete a impressão ao Anexo II. A apresentação não precisa copiar a de uma operadora. O novo modelo organiza emitente, destinatário, código do assinante, contrato, competência, período, vencimento, valor, identificação da nota, chave agrupada, QR Code, protocolo e data da autorização, itens e tributos, mensagens fiscais e informações complementares. Os dados são os do XML autorizado; não são substituídos pelo cadastro atual. Campos ausentes ficam identificados e não são estimados. Valores zero expressos no XML permanecem zero.

## Seleção e preservação

Na configuração nativa de NFCom, a seção **Modelo do DANFE-COM — addon NFCom/DICI** tem seleção independente e botão próprio. O campo nativo `laynfcom`, os quatro modelos originais, a configuração fiscal, o banco fiscal e os XML não são modificados. O padrão do addon permanece `classic`. A escolha `moc` afeta impressão, download, lote e PDF por e-mail do addon.

A seleção é guardada fora do diretório web, com sessão/permissão de configuração nativas, CSRF, escrita atômica, backup e rollback. O plano de envio registra o modelo da prévia.

## Cobrança

A cobrança vem depois do encerramento do DANFE-COM, em área separada, podendo ocupar outra página. Usa código existente do título nativo ou do XML e Pix do XML. Não emite boleto, não cria Pix e não altera o título. A área não aparece quando não existem dados reconhecidos.

Códigos bancários de 44 posições e linhas de 47 são conferidos pelos dígitos verificadores. Para valor fixo, o código é confrontado com o valor do título; arrecadação de 48 posições ainda não é renderizada. A imagem reutiliza os padrões nativos do MK-Auth. O Pix copia e cola exige estrutura e CRC válidos; quando o XML traz apenas URL HTTPS, é apresentado como link, sem inventar payload bancário. Essa conferência é estrutural, não é confirmação bancária de registro, titularidade ou pagamento. Títulos pagos têm o estado informado e os códigos de pagamento suprimidos.

## Validação

PHP 7.3/8.0, modelo clássico por padrão, seleção/backups em fixture isolada, dados históricos, dedução/devolução, ausência de cobrança inválida, duas notas reais e lote. Os códigos de barras e Pix foram decodificados do PDF renderizado e comparados ao conteúdo original por hash. A avaliação cobre os XML ensaiados, sem certificação formal de todos os cenários fiscais/UF ou de grupos futuros da reforma tributária.

## Prévia antes de salvar

Em Configurações da NFCom, selecione um modelo e clique em **Pré-visualizar modelo**. Informe opcionalmente o número de uma NFCom concluída; em branco, a última concluída será utilizada. O PDF abre em outra aba, respeitando sessão e permissão de configuração, sem salvar a seleção, enviar e-mail ou alterar o XML.

## Compatibilidade entre instalações — 2.0.4

O botão **Modelo DANFE-COM** abre a página autenticada do addon `nfcom_print_settings.php`, evitando depender da rota de configuração nativa de cada versão. A consulta de opções e permissões identifica os métodos públicos nativos pela assinatura, sem nomes ofuscados fixos. Interfaces ausentes ou ambíguas são recusadas. A autorização continua vinculada ao operador da sessão administrativa nativa.
