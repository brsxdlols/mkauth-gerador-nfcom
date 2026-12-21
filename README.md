# MK-Auth — Gerador NFCOM / NF DICI

## Impressão com paginação do PDF — 2.2.2

O botão Imprimir abre o mesmo PDF paginado pelo servidor, em vez do HTML. Use a impressão do visualizador de PDF para manter a paginação no celular. Notas curtas podem ocupar uma página A4, incluindo a cobrança; notas maiores mantêm as páginas necessárias sem cortar dados ou reduzir códigos de leitura.

## Correção móvel — 2.2.1

A prévia ajusta a escala da nota à largura e altura disponíveis no celular. Imprimir abre somente o DANFE-COM em uma aba própria; a chamada de impressão ocorre nessa página, evitando que navegadores móveis imprimam a listagem do addon ao receber uma chamada de um iframe. O PDF enviado ao cliente continua identificado como DANFE-COM, com os dados do XML autorizado.

## Interface VPSCloud — 2.2.0

- Navegação e tabelas padronizadas nas etapas de NFCom, DICI e PPP, com ações agrupadas e adaptação para celular.
- Visualização da nota e configuração do modelo DANFE-COM em modais, com prévia antes de salvar.
- Impressão com barra de ações e paginação compacta em A4. Notas curtas com boleto/Pix podem caber em uma página; documentos maiores continuam em páginas adicionais.
- XML autorizado, modelos nativos e configuração de emissão são preservados. A área de cobrança usa apenas dados existentes e válidos.
- O instalador verifica previamente a disponibilidade do carregador AppArmor quando há processos PHP confinados, evitando substituir o addon em um ambiente incompatível.

## Modelo opcional baseado no MOC — 2.0.0

A configuração nativa de NFCom recebe uma seção independente para escolher o modelo do addon. O novo DANFE-COM usa o XML autorizado, inclui assinante, período, protocolo/data de autorização, itens e tributos detalhados, e apresenta cobrança existente em área separada. O modelo atual continua como padrão; modelos nativos e configurações de emissão não são alterados. Veja [referências, limites e validações](docs/modelo-moc.md).


Distribuição independente do addon Gerador de NFcom + DICI para MK-Auth, incluindo o layout `modelo01` de impressão NFCOM.

## Instalação ou atualização

Execute como `root` no servidor MK-Auth:

```sh
curl -fsSL https://raw.githubusercontent.com/brsxdlols/mkauth-gerador-nfcom/main/install.sh | sh
```

O comando sempre baixa a versão atual da branch `main`. O instalador valida o pacote antes de alterar o MK-Auth, cria backup com data/hora e pode ser executado novamente sem duplicar o menu.

## Destinos

- Addon: `/opt/mk-auth/admin/addons/gerador_nf_dici`
- Layout: `/opt/mk-auth/print_pdf/nfcom/modelo01`
- Menu: `/opt/mk-auth/admin/addons/addon.js`
- Backups: `/opt/mk-auth/backups/gerador_nf_dici/AAAAmmdd-HHMMSS`

O addon reutiliza `/opt/mk-auth/include/conexao.php`; nenhuma senha de banco é distribuída.

## Rollback

Baixe o instalador e informe um backup, ou use `latest`:

```sh
curl -fsSL https://raw.githubusercontent.com/brsxdlols/mkauth-gerador-nfcom/main/install.sh -o /tmp/install-gerador-nfcom.sh
sh /tmp/install-gerador-nfcom.sh --rollback latest
```

## Compatibilidade e segurança

- Requer MK-Auth em `/opt/mk-auth`, PHP CLI, `tar` e `curl` ou `wget`.
- Compatível com nomes de sessão e páginas `.hhvm` usados por instalações antigas.
- O instalador não altera banco, clientes, certificados nem documentos fiscais.
- Antes da troca, addon, layout e `addon.js` existentes são copiados integralmente para backup.
- Arquivos locais, logs, certificados, chaves, configurações particulares e `desktop.ini` não fazem parte da distribuição.

## Correções da versão 1.1.0

- Detecta automaticamente sessões `mka`, `MKA` e a sessão PHP ativa do painel.
- Mantém o resultado da geração DICI na tela e mostra erros retornados pelo servidor.
- Gera o CSV DICI diretamente em UTF-8 com BOM e finais de linha CRLF, conforme exigência exibida pelo portal da ANATEL.
- Não depende mais do privilégio MySQL `INTO OUTFILE` para gerar o arquivo DICI.

## Novidades da versão 1.2.0

- Remove todas as mensagens, dados e botões de doação/Pix do addon.
- Adiciona o botão **Como enviar à ANATEL**, com guia passo a passo para envio, processamento, correção de ocorrências e obtenção do comprovante no sistema Coleta de Dados.
- Inclui links oficiais da ANATEL e alerta para sempre conferir agenda, leiaute e material de apoio vigentes.

## Correções da versão 1.2.1

- Impede a geração de DICI com `COD_IBGE` vazio, que aparecia no CSV como dois pontos e vírgulas consecutivos depois do mês.
- Completa o IBGE sem alterar o banco quando Cidade/UF correspondem de forma inequívoca ao cadastro municipal do MK-Auth, inclusive com diferenças de acentuação e espaços.
- Quando o município não pode ser determinado com segurança, bloqueia o arquivo e informa os clientes que precisam de correção cadastral.

## Correções da versão 1.2.2

- Adota a mesma consulta DICI do addon de referência que já funciona no MK-Auth, usando diretamente o `cidade_ibge` cadastrado.
- Remove a tentativa de localizar ou completar códigos IBGE e não altera cadastros nem o banco.
- Mantém a melhoria de saída: CSV com 11 colunas, separador `;`, finais de linha CRLF e UTF-8 com BOM.

## Correções da versão 1.2.3

- Remove a rolagem horizontal indevida da página do addon.
- Mantém a rolagem somente dentro das tabelas quando a tela for estreita.
- Corrige larguras em `vw` que podiam ultrapassar a área visível do navegador.

## Correções da versão 1.2.4

- Elimina a segunda barra vertical causada pela combinação de overflow em `html` e `body`.
- Remove alturas fixas e rolagens internas artificiais das telas DICI e PPP.
- Em telas grandes, ajusta as tabelas à largura disponível; em telas pequenas, preserva a rolagem horizontal responsiva.

## Correções da versão 1.2.5

- Passa a carregar o CSS corretivo também nas telas DICI, PPP e Ativar DICI/NF.
- Elimina a rolagem horizontal que permanecia no histórico DICI por falta desse CSS.

## Correções da versão 1.1.1

- Centraliza a validação da sessão autenticada do MK-Auth e elimina chamadas duplicadas a `session_name()` nas páginas do addon.
- Corrige a tela `Acesso negado` em instalações com PHP 8 quando o usuário já está autenticado no painel.

## Validação manual sem emitir NFCOM

Após instalar, autentique-se no painel e abra **Opções → NFCOM / Gerador NF DICI**. Confirme apenas carregamento, navegação e presença do layout; não processe ou emita documento fiscal em produção durante o teste.

## Licença

MIT. Consulte [LICENSE](LICENSE).

## Relatório de Tráfego incluído

O instalador também instala o relatório em `/admin/addons/rel_trafego/` e registra **Provedor → Relatorio de Trafego**, sem duplicar atalhos. Mostra download, upload e total por período usando somente consultas à tabela RADIUS. Reutiliza a conexão oficial do MK-Auth. O backup e o rollback incluem o relatório.

## Instalação única: NFCOM + DICI + Tráfego

Execute como root no servidor MK-Auth:

```sh
curl -fsSL https://raw.githubusercontent.com/brsxdlols/mkauth-gerador-nfcom/main/install-all.sh | sh
```

Executa os dois instaladores oficiais, com backups próprios. Em caso de falha, interrompe e preserva os backups; não há rollback automático conjunto. Os três atalhos ficam em **Provedor**.

## DANFE-COM XML — versão 1.3.0

Impressão e download PDF no servidor a partir do XML autorizado, com dados históricos, paginação de até 50 registros e preservação dos patches emergenciais do modelo nativo. Consulte [validação, dependências e limites do envio por e-mail](docs/danfe-com-xml.md).


## Envio de NFCom — 1.4.0

Botao **Enviar** com modal, remetente do sistema, destinatario editavel, escolha PDF/XML, previa e modelo com variaveis. Configuracao preservada fora do addon, credenciais oficiais e protecao contra duplicidade. Veja [configuracao e permissoes](docs/envio-nfcom.md).

## E-mail em segundo plano — 2.1.0

Testes SMTP, sondagem ao gravar e envio de documentos podem usar fila privada, processada por cron como `www-data`. A tela acompanha o resultado; o primeiro processamento pode levar cerca de um minuto. O instalador cria backup e rollback do cron e de inclusões locais AppArmor limitadas ao armazenamento privado; as regras de rede do PHP web permanecem intactas. Senhas SMTP não são gravadas na fila. Solicitações repetidas mantêm o identificador e não geram reenvio automático.
