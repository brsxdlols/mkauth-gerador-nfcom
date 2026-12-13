# DANFE-COM pelo XML autorizado — 1.3.0

O instalador da Dashboard chama `scripts/install-nfcom-dependency.sh`, que baixa `install-all.sh` deste repositório. Esse script executa os instaladores NFCOM e DICI. Antes desta correção, NFCOM 1.2.5 substituía integralmente o modelo 01 e podia reinstalar os marcadores incorretos.

## Fluxo corrigido

- A listagem do addon envia os UUIDs selecionados para `print_xml.php`, com limite de 50 notas por lote. A impressão e o download usam o mesmo HTML renderizado no servidor.
- O endpoint inclui o `sessao_admin.hhvm` original, assim como o endpoint XML nativo. Não cria operadores, cookies, sessões ou acesso público ao XML.
- A consulta preparada lê somente chave e status de `sis_nfcom`. O XML é lido do mesmo cache usado por `nfcom_xml.hhvm`: `DIR2CACHE/nfcom/<chave>.xml`.
- Namespace, raiz `nfcomProc`, status de autorização 100, protocolo, ID, chave e associação entre chave e registro são conferidos antes de produzir qualquer documento do lote. Isso não é uma nova validação criptográfica da assinatura do XML.
- Dados fiscais, itens, emitente e destinatário vêm exclusivamente do XML histórico. A referência financeira não é utilizada. Ausências ficam explícitas; não há busca substitutiva no cadastro atual.
- Quantidade é `prod/qFaturada`, unitário é `prod/vItem` e total do item é `prod/vProd`. Não se recalculam impostos ou totais a partir desses campos. A precisão decimal do XML é preservada.
- IBPT é apresentado somente quando existe `total/vTotTrib`. A ausência não vira zero ou valor estimado.
- QR Code usa exatamente `infNFComSupl/qrCodNFCom` e é gerado localmente, preferencialmente com a biblioteca QR nativa. Nenhuma imagem fiscal é enviada a serviço externo.
- PDF usa `wkhtmltopdf` local, com JavaScript e acesso a arquivos locais desativados e prazo máximo. Temporários são privados e removidos no final da requisição.

## Layouts e patches anteriores

O design personalizado foi mantido em `addon/print/nota.html` e `topo.html`, com ajustes de impressão compatíveis com o motor PDF. Os 13 marcadores inválidos também foram corrigidos no arquivo legado distribuído em `layout/modelo01/nota.html`; campos sem correspondência nativa não recebem números inventados.

O instalador **preserva o modelo 01 existente**, inclusive os patches BF V1.0/V1.1. Se existir `bf-nfcom-xml-fix.js`, ele é preservado e a detecção é registrada no backup. O novo fluxo não inclui esse JavaScript e não depende da janela de origem. Os arquivos nativos ofuscados não são modificados.

## Listagens

As quatro telas principais consultam no máximo 50 registros por página, com ordenação estável, anterior/próxima e filtros preservados. Os adicionais são agregados somente para os títulos da página. Totais e seleção em lote são identificados como pertencentes à página atual. As ações fiscais nativas existentes não são executadas pela instalação ou pelos testes.

## Validação e limites

- Leitor e renderização testados em PHP 7.3 e 8.0; autenticação e caminhos nativos inspecionados na instalação MK-AUTH 25.08 do servidor de validação.
- Nota de referência: competência, base ICMS, ICMS, total e protocolo conferidos com o XML autorizado. PDF A4 inspecionado visualmente.
- Testes sintéticos cobrem múltiplos serviços, valores unitários e totais distintos, precisão, tributos ausentes, independência entre notas, namespace inválido, chave divergente, autorização inválida e entidades XML externas.
- Instalação repetida e rollback são testados em uma árvore isolada, incluindo preservação do patch emergencial e do modelo nativo.
- O teste autenticado da interface e dos botões deve ser confirmado por operador do painel. Não se inventa uma sessão administrativa para testes.
- O botão de envio legado aponta para `send_nfcom.hhvm`, ausente no servidor de validação auditada. Essa era a limitação da versão 1.3.0. A partir da 1.4.0, o addon usa seu próprio modal e serviço de envio autenticado; veja [envio de NFCom](envio-nfcom.md). A rota nativa ausente não é recriada nem alterada.
- Não há alegação de compatibilidade com todas as versões do MK-AUTH. Instalações com outro controle de sessão ou armazenamento XML precisam de inspeção antes de ampliar o suporte.

## Backup e rollback

O instalador salva addon, menu e modelo nativo antes de substituir o código. O rollback oficial restaura esses arquivos. Na aplicação assistida do servidor de validação, também foram guardados hashes dos arquivos nativos e do modelo para confirmar que permaneceram inalterados.

Referência de leiaute dos itens: [MOC Online NFCom — DANFE-COM](https://moc.sped.fazenda.pr.gov.br/NFCom/DANFECOM.html).

## 1.3.1 — navegacao das listagens

Corrige a codificacao duplicada dos textos da paginacao. Os controles ficam depois da tabela e do formulario de selecao: primeira, anterior, numeros, proxima, ultima e salto direto de pagina. Filtros sao preservados e os botoes de limite ficam inativos. O limite no banco permanece em 50 registros.


## Logo no documento (1.8.0)

Impressao, download e anexo PDF usam a logo nativa do provedor incorporada como imagem data URI, sem depender de URL, navegador ou acesso a arquivos locais pelo conversor. A imagem e opcional: quando ausente, o documento continua sem imagem quebrada. Nome, CNPJ, endereco, tributos, itens e protocolo permanecem os do XML autorizado. A logo e apenas identidade visual atual do provedor.
