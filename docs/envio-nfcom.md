# Envio de NFCom — 1.4.0

Na tela **NFCom Concluídas**, cada nota possui o botão **Enviar**. O botão **Enviar selecionadas**, ao final da lista, abre o mesmo modal com as notas marcadas (até 50). Nenhuma mensagem é enviada só por abrir a janela.

O modal exibe o remetente configurado no servidor de e-mail do MK-Auth, o destinatário cadastrado de cada nota, o formato dos anexos e a prévia do assunto/texto. É possível corrigir o destinatário antes de enviar. Endereços ausentes, múltiplos ou inválidos precisam ser corrigidos explicitamente; não são enviados silenciosamente.

Formatos: **PDF + XML autorizado**, **somente PDF** ou **somente XML autorizado**. O PDF utiliza o mesmo renderizador XML da impressão/download; o XML é anexado com os bytes originais do cache nativo. Não se reemitem nem se alteram notas para enviar documentos.

## Modelo de mensagem

O botão **Configurar envio de e-mail** nas quatro listagens permite salvar o assunto e texto padrão. A edição usa a permissão nativa `perm_config`; o envio exige `perm_mensagem` e sessão administrativa nativa. O texto é simples, sem HTML executável.

Variáveis:

| Variável | Origem |
| --- | --- |
| `{nome_cliente}` | Nome atual no cadastro; XML histórico se o cadastro não existir |
| `{numero}`, `{serie}` | XML autorizado |
| `{competencia}`, `{valor_total}`, `{vencimento}` | XML autorizado |
| `{nome_provedor}`, `{protocolo}` | XML autorizado |
| `{documentos}` | Descrição dos anexos selecionados |

O nome cadastral é usado na saudação. A identidade fiscal e os endereços dentro do PDF/XML continuam sendo os históricos do XML autorizado.

O modelo fica em `/var/lib/mkauth-nfcom-mail/template.json`, fora do addon substituído pelo instalador. O instalador preserva e faz backup do modelo existente; cada gravação também cria backup privado. Comprovantes de envio ficam em `receipts/`, sem senhas SMTP ou conteúdo de autenticação. O rollback não apaga os comprovantes.

## Transporte e segurança

- Utiliza a biblioteca **PHPMailer já instalada no MK-Auth**, lendo remetente, servidor e credenciais das opções nativas. Não altera o cliente Mutt selecionado no painel nem as configurações globais de SMTP.
- TLS e verificação de certificado/hostname permanecem ativos. O contexto PHP usa a cadeia de certificados disponível no sistema, inclusive quando o PHP personalizado aponta para um diretório de certificados inexistente.
- Um token CSRF é obrigatório para prévia, configuração e envio. As mensagens enviadas correspondem à prévia registrada na sessão, com validade de 15 minutos.
- O lote é processado por requisições individuais, com progresso e interrupção no primeiro erro. Cada envio possui identificador e bloqueio exclusivos. Repetir a mesma requisição retorna o comprovante existente; não dispara outro e-mail.
- Em falha ou resultado incerto do SMTP, não há reenvio automático. Aceite SMTP não significa confirmação da caixa de entrada do destinatário.
- Os registros administrativos do envio ficam em arquivos privados. Banco fiscal, XMLs, autorização SEFAZ e arquivos nativos ofuscados não são modificados.

Os testes cobrem configuração com backup, variáveis, nome cadastral, formatos de anexos, filtros de destinatário, rejeição de cabeçalhos inválidos e repetição de requisição. A interface foi exercitada com dados fictícios em ambiente isolado. A sessão autenticada real do operador continua sendo exigida no painel.

## Testar e-mail

O botao **Testar e-mail** abre um modal exclusivo de teste com remetente visivel e campo para o destinatario de teste. Envia uma mensagem simples, sem PDF, XML ou dados de clientes, usando o SMTP configurado. O aceite e mostrado no modal, com protecao contra duplo clique e reenvio automatico. A confirmacao de chegada depende da caixa do destinatario.


O modal permite adicionar ate 10 destinatarios opcionais por nota, em copia oculta, com validacao e deduplicacao. Esses enderecos valem somente para o envio. O link de alteracao abre o cadastro nativo em outra aba; Recarregar e-mail do cadastro atualiza o destinatario principal antes de uma nova previa.


## Cliente de envio (1.5.0)

O teste e as notas respeitam client_smtp: mutt usa o executavel e mutt.cfg nativos; php usa PHPMailer. Desativado bloqueia o envio, sem fallback automatico. Remetente e comprovante exibem o cliente usado. Uma troca de cliente depois da previa exige nova previa.

O Mutt instalado nao preserva imagens CID. Nesse transporte a logo segue como anexo e a previa informa a limitacao; o PHPMailer mantem a logo incorporada. PDF/XML sao preservados e destinatarios opcionais recebem copia oculta.


## Validacao apos salvar (1.6.0)

Na tela nativa de servidor de e-mail, o addon preserva o endpoint original de salvamento e confere os dados persistidos antes da sondagem SMTP. O modal mostra conexao, TLS e autenticacao, sem enviar mensagem. A senha nao e registrada nem devolvida; a confirmacao usa hash em memoria. O Mutt consulta sua configuracao efetiva; PHPMailer usa as opcoes salvas. Sao exigidas a sessao administrativa, permissao de configuracao e CSRF. A entrega continua sendo validada pelo botao de teste de envio.

A observacao junto ao cliente recomenda PHPMailer para logo no corpo da mensagem. O quadro de teste usa a mesma estrutura de colunas do formulario.


A sondagem ao gravar usa a biblioteca SMTP comum para conectar e autenticar com o perfil selecionado; ela nao executa um envio pelo Mutt. O teste completo pelo cliente selecionado acontece no botao Enviar e-mail de teste. A interface distingue perfil consultado de transporte de envio.


## Teste do cliente ao gravar (1.7.0)

O fluxo atual substitui a sondagem comum da versao 1.6 por envio real usando o cliente selecionado. O salvamento continua pelo endpoint nativo e os dados persistidos sao conferidos. Se houver destinatario de teste valido preenchido, o teste e executado apos gravar; se estiver vazio, o modal pede o endereco antes de enviar. O aceite SMTP e exibido com o transporte efetivo. Falhas nao provocam troca de cliente nem reenvio automatico. A chegada deve ser confirmada na caixa do destinatario.

O endpoint de sondagem direta permanece apenas por compatibilidade com paginas antigas; o novo fluxo de gravar nao o utiliza.
