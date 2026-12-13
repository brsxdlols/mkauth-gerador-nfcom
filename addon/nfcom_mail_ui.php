<dialog id="bf-nfcom-mail-dialog" class="bf-mail-dialog" aria-labelledby="bf-mail-title">
  <div class="bf-mail-head"><h2 id="bf-mail-title">Enviar NFCom por e-mail</h2><button type="button" id="bf-mail-close" aria-label="Fechar">&times;</button></div>
  <div class="bf-mail-content">
    <p>Confira os endere&#231;os e os anexos antes de enviar. Cada nota ser&#225; enviada separadamente.</p>
    <label for="bf-mail-from">Remetente do sistema</label><input id="bf-mail-from" class="form-control" readonly>
    <p class="bf-mail-hint">Definido em <a href="../../conf_email_serv.hhvm" target="_blank" rel="noopener">Op&#231;&#245;es &rarr; E-mail &rarr; Servidor</a>. A senha SMTP n&#227;o &#233; exibida aqui.</p>
    <p id="bf-mail-logo-info" class="bf-mail-hint"></p>
    <label for="bf-mail-format">Anexos</label><select id="bf-mail-format" class="form-select"><option value="both">PDF + XML autorizado</option><option value="pdf">Somente PDF (DANFE-COM)</option><option value="xml">Somente XML autorizado</option></select>
    <div id="bf-mail-recipients" class="bf-mail-recipients"></div>
    <details id="bf-mail-edit-message"><summary>Editar mensagem deste envio</summary>
      <label for="bf-mail-subject-template">Assunto</label><input id="bf-mail-subject-template" class="form-control" maxlength="240">
      <label for="bf-mail-body-template">Texto</label><textarea id="bf-mail-body-template" class="form-control" rows="7" maxlength="8000"></textarea>
      <p class="bf-mail-hint">Vari&#225;veis: {nome_cliente}, {numero}, {serie}, {competencia}, {valor_total}, {vencimento}, {nome_provedor}, {protocolo}, {documentos}.</p>
    </details>
    <div class="bf-mail-preview"><h3>Pr&#233;via da mensagem</h3><p id="bf-mail-preview-subject"></p><pre id="bf-mail-preview-body"></pre></div>
    <p id="bf-mail-status" role="status" aria-live="polite"></p>
  </div>
  <div class="bf-mail-actions"><button type="button" id="bf-mail-refresh" class="btn btn-outline-primary">Atualizar pr&#233;via</button><button type="button" id="bf-mail-submit" class="btn btn-primary" disabled>Enviar agora</button></div>
</dialog>
<dialog id="bf-nfcom-template-dialog" class="bf-mail-dialog" aria-labelledby="bf-template-title">
  <div class="bf-mail-head"><h2 id="bf-template-title">Configurar mensagem de envio</h2><button type="button" id="bf-template-close" aria-label="Fechar">&times;</button></div>
  <div class="bf-mail-content">
    <p>Este modelo ser&#225; usado nos pr&#243;ximos envios. O nome do cliente vem do cadastro; os dados fiscais e os documentos v&#234;m do XML autorizado.</p>
    <label style="display:flex;align-items:center;gap:8px"><input id="bf-template-logo" type="checkbox" style="width:auto"> Incluir logo do provedor no e-mail</label><p id="bf-template-logo-info" class="bf-mail-hint">Usa a logo cadastrada no MK-Auth, incorporada &#224; mensagem.</p>

    <label for="bf-template-subject">Assunto padr&#227;o</label><input id="bf-template-subject" class="form-control" maxlength="240">
    <label for="bf-template-body">Texto padr&#227;o</label><textarea id="bf-template-body" class="form-control" rows="10" maxlength="8000"></textarea>
    <p class="bf-mail-hint">{nome_cliente}: nome no cadastro &bull; {numero} &bull; {serie} &bull; {competencia} &bull; {valor_total} &bull; {vencimento} &bull; {nome_provedor} &bull; {protocolo} &bull; {documentos}</p>
    <p id="bf-template-status" role="status" aria-live="polite"></p>
  </div>
  <div class="bf-mail-actions"><button type="button" id="bf-template-defaults" class="btn btn-outline-secondary">Usar texto padr&#227;o</button><button type="button" id="bf-template-save" class="btn btn-primary">Salvar modelo</button></div>
</dialog>
<dialog id="bf-nfcom-test-dialog" class="bf-mail-dialog bf-test-dialog" aria-labelledby="bf-test-title">
  <div class="bf-mail-head"><h2 id="bf-test-title">Testar envio de e-mail</h2><button type="button" id="bf-test-close" aria-label="Fechar">&times;</button></div>
  <div class="bf-mail-content">
    <p>Envie uma mensagem para verificar o funcionamento do servi&#231;o de e-mail.</p>
    <label for="bf-test-from">Remetente do sistema</label><input id="bf-test-from" class="form-control" readonly>
    <label for="bf-test-recipient">Destinat&#225;rio do teste</label><input id="bf-test-recipient" class="form-control" type="email" placeholder="Seu e-mail para receber o teste" autocomplete="off">
    <label for="bf-test-logo" style="display:flex;align-items:center;gap:8px"><input id="bf-test-logo" type="checkbox" style="width:18px;height:18px;min-height:18px;flex:0 0 18px"> Enviar com logo do provedor</label>
    <p class="bf-mail-hint">PHPMailer: logo no corpo. Mutt instalado neste servidor: logo como anexo.</p>
    <p class="bf-mail-hint">Usa a configura&#231;&#227;o salva do servidor de e-mail.</p>
    <p id="bf-test-status" role="status" aria-live="polite"></p>
  </div>
  <div class="bf-mail-actions"><button type="button" id="bf-test-send" class="btn btn-primary" disabled>Enviar e-mail de teste</button></div>
</dialog>
<link rel="stylesheet" href="nfcom_mail.css?v=1.7.3">
<script src="nfcom_mail.js?v=1.7.3" defer></script>
