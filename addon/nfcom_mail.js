(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const modal = byId('bf-nfcom-mail-dialog'), config = byId('bf-nfcom-template-dialog'), testModal=byId('bf-nfcom-test-dialog');
  if (!modal || !config) return;
  let boot, entries = [], busy = false, revision = 0;
  const list=byId('lista');
  if(list && list.tHead){
    const headers=Array.from(list.tHead.rows[0].cells).map(cell=>cell.textContent.replace(/\s+/g,' ').trim());
    Array.from(list.tBodies).forEach(body=>Array.from(body.rows).forEach(row=>{
      if(row.cells.length!==headers.length)return;
      Array.from(row.cells).forEach((cell,index)=>cell.dataset.label=headers[index]);
    }));
    list.classList.add('bf-mobile-records');
  }

  const status = (text, error = false) => { const el = byId('bf-mail-status'); el.textContent = text; el.className = error ? 'bf-mail-error' : ''; };
async function waitForMailJob(job,api){
 for(let attempt=0;attempt<150;attempt++){
  await new Promise(resolve=>setTimeout(resolve,1200));
  const response=await fetch(api+'?scope=job&id='+encodeURIComponent(job.job_id),{credentials:'same-origin',cache:'no-store'});
  let value;try{value=await response.json();}catch{throw Error('Sessão expirada ao consultar o envio. Confira o e-mail antes de repetir.');}
  if(!response.ok)throw Error(value.error||'Não foi possível consultar o envio.');
  if(value.ready){if(!value.ok)throw Error(value.response?.error||value.response?.result?.error||'Falha no processamento de e-mail.');return value.response;}
 }
 throw Error('Processamento ainda sem confirmação. Confira o e-mail antes de repetir o envio.');
}
  async function request(data,scope) {
    const response = await fetch('nfcom_mail_api.php'+(scope?'?scope='+encodeURIComponent(scope):''), data ? { method:'POST', credentials:'same-origin', cache:'no-store', headers:{'Content-Type':'application/json'}, body:JSON.stringify({...data,csrf:boot.csrf}) } : {credentials:'same-origin',cache:'no-store'});
    let value;
    try { value = await response.json(); } catch { throw new Error('Sessão expirada ou resposta indisponível. Entre novamente no painel.'); }
    if (!response.ok) { const e = new Error(value.error || value.result?.error || 'Não foi possível concluir.'); e.result = value.result; throw e; }
    if(value.queued){const el=byId('bf-nfcom-test-dialog').open?byId('bf-test-status'):byId('bf-mail-status');el.textContent='Aguardando processamento de e-mail (pode levar cerca de um minuto)...';return waitForMailJob(value,'nfcom_mail_api.php');}
    return value;
  }
  async function bootstrap(scope) { boot = await request(null,scope); return boot; }
  function currentTemplate() { return {subject:byId('bf-mail-subject-template').value,body:byId('bf-mail-body-template').value,include_logo:!!boot.template.include_logo}; }
  function invalidate() { revision++; byId('bf-mail-submit').disabled=true; status('Alterações pendentes. Atualize a prévia para enviar.'); }
  function showPreview(entry) {
    byId('bf-mail-preview-subject').textContent=entry.preview.subject;
    byId('bf-mail-preview-body').textContent=entry.preview.body;
    byId('bf-mail-logo-info').textContent=entry.preview.include_logo?(entry.preview.sender.transport==='Mutt'?'Mutt: a logo sera enviada como anexo; este cliente nao preserva imagens incorporadas.':'A logo do provedor sera incluida na mensagem.'):'Mensagem sem logo do provedor.';
  }
  function makeRecipient(entry,index) {
    const box=document.createElement('div');box.className='bf-mail-recipient';
    const title=document.createElement('strong');title.textContent='NFCom '+entry.preview.number+' · '+entry.preview.customer;
    const label=document.createElement('label');label.textContent='Destinatário';label.htmlFor='bf-mail-to-'+index;
    const input=document.createElement('input');input.id=label.htmlFor;input.type='email';input.className='form-control';input.required=true;input.value=entry.preview.recipient;input.autocomplete='off';
    const hint=document.createElement('small');hint.textContent=entry.registered_email ? 'E-mail no cadastro: '+entry.registered_email : 'Sem e-mail no cadastro. Informe o destinatário.';
    const result=document.createElement('small');result.setAttribute('aria-live','polite');
    entry.input=input;entry.result=result;entry.extraInputs=[];
    const extraBox=document.createElement('div');extraBox.className='bf-mail-extra-list';
    const add=document.createElement('button');add.type='button';add.className='btn btn-link';add.textContent='+ Outro destinatário';
    const note=document.createElement('small');note.textContent='Até 10 cópias ocultas, somente neste envio.';
    add.addEventListener('click',()=>{
      if(entry.extraInputs.length>=10)return;
      const row=document.createElement('div');row.className='bf-mail-extra-row';
      const field=document.createElement('input');field.type='email';field.required=true;field.className='form-control';field.placeholder='Outro e-mail';field.setAttribute('aria-label','E-mail adicional');
      const remove=document.createElement('button');remove.type='button';remove.className='btn btn-link';remove.textContent='Remover';
      field.addEventListener('input',invalidate);remove.addEventListener('click',()=>{entry.extraInputs=entry.extraInputs.filter(x=>x!==field);row.remove();add.disabled=false;invalidate();});
      entry.extraInputs.push(field);row.append(field,remove);extraBox.append(row);add.disabled=entry.extraInputs.length>=10;invalidate();field.focus();
    });
    const edit=document.createElement('a');edit.textContent='Alterar cadastro';edit.target='_blank';edit.rel='noopener';
    if(entry.customer_edit_url)edit.href=entry.customer_edit_url;else edit.hidden=true;
    const reread=document.createElement('button');reread.type='button';reread.className='btn btn-link';reread.textContent='Usar e-mail do cadastro';
    reread.addEventListener('click',async()=>{invalidate();try{const value=await request({action:'preview',uuid:entry.uuid,format:byId('bf-mail-format').value,template:currentTemplate()});input.value=value.registered_email;hint.textContent='E-mail no cadastro: '+value.registered_email;await refresh();}catch(e){status(e.message,true);}});
    input.addEventListener('input',invalidate);input.addEventListener('focus',()=>showPreview(entry));
    const options=document.createElement('details');options.className='bf-mail-recipient-options';
    const summary=document.createElement('summary');summary.textContent='Cadastro e cópias';
    const links=document.createElement('div');links.className='bf-mail-customer-links';links.append(edit,reread);
    options.append(summary,hint,links,extraBox,add,note);
    box.append(title,label,input,options,result);return box;
  }
  async function refresh() {
    if (busy) return;
    const current=++revision;byId('bf-mail-submit').disabled=true;status('Preparando prévia dos documentos...');
    try {
      for (const entry of entries) {
        const value=await request({action:'preview',uuid:entry.uuid,recipient:entry.input.value.trim(),additional_recipients:entry.extraInputs.map(x=>x.value.trim()),format:byId('bf-mail-format').value,template:currentTemplate()});
        if(current!==revision) return;
        entry.id=value.id;entry.preview=value.preview;entry.valid=value.valid_recipient;
        entry.result.textContent=entry.valid?'':'Informe um e-mail válido.';entry.result.className=entry.valid?'':'bf-mail-error';
      }
      if(current!==revision) return;
      showPreview(entries[0]);const valid=entries.every(x=>x.valid);
      byId('bf-mail-submit').disabled=!valid;status(valid?'':'Corrija os destinatários e atualize a prévia.',!valid);
    } catch(e) { status(e.message,true); }
  }
  async function open(ids) {
    if (modal.open || busy) return;
    const generation=++revision;
    ids=[...new Set(ids)];if(!ids.length || ids.length>50) { alert('Selecione entre 1 e 50 notas da página atual.'); return; }
    modal.querySelectorAll('details').forEach(el=>el.open=false);modal.querySelector('.bf-mail-content').scrollTop=0;
    entries=[];byId('bf-mail-recipients').replaceChildren();byId('bf-mail-submit').disabled=true;modal.showModal();status('Carregando configuração de envio...');
    const loadingControls=['bf-mail-format','bf-mail-subject-template','bf-mail-body-template','bf-mail-refresh'];
    loadingControls.forEach(id=>byId(id).disabled=true);
    try {
      await bootstrap();if(generation!==revision || !modal.open)return;byId('bf-mail-from').value=boot.sender.name+' <'+boot.sender.email+'> ('+boot.sender.transport+')';
      byId('bf-mail-subject-template').value=boot.template.subject;byId('bf-mail-body-template').value=boot.template.body;
      for (const uuid of ids) {
        const value=await request({action:'preview',uuid,format:byId('bf-mail-format').value,template:currentTemplate()});
        if(generation!==revision || !modal.open)return;
        const entry={...value,uuid,valid:value.valid_recipient};entries.push(entry);
        byId('bf-mail-recipients').append(makeRecipient(entry,entries.length-1));
      }
      showPreview(entries[0]);const valid=entries.every(x=>x.valid);byId('bf-mail-submit').disabled=!valid;
      status(valid?'':'Corrija os destinatários e atualize a prévia.',!valid);
    } catch(e) { status(e.message,true); }
    finally { if(generation===revision && modal.open)loadingControls.forEach(id=>byId(id).disabled=false); }
  }
  async function send() {
    if(busy || byId('bf-mail-submit').disabled) return;
    busy=true;byId('bf-mail-submit').disabled=true;
    const controls=modal.querySelectorAll('button,input,select,textarea');controls.forEach(el=>el.disabled=true);
    try {
      for(let i=0;i<entries.length;i++) {
        const entry=entries[i];status('Enviando '+(i+1)+' de '+entries.length+'...');
        const data=await request({action:'send',id:entry.id});
        entry.result.textContent='Aceito pelo servidor SMTP para '+data.result.recipient+' via '+data.result.transport+'.';entry.result.className='bf-mail-success';entry.sent=true;
      }
      status('Envio concluído: '+entries.length+' mensagem(ns) aceita(s) pelo SMTP. A entrega final depende do servidor destinatário.');
    } catch(e) { status(e.message+' O lote foi interrompido. Os envios anteriores não serão repetidos automaticamente.',true); }
    finally { busy=false;controls.forEach(el=>el.disabled=false);byId('bf-mail-submit').disabled=true;byId('bf-mail-refresh').disabled=true; }
  }
  document.addEventListener('click',e=>{
    const single=e.target.closest('.bf-nfcom-email');const batch=e.target.closest('.bf-nfcom-email-batch');const settings=e.target.closest('.bf-nfcom-mail-config');const test=e.target.closest('.bf-nfcom-mail-test');
    if(single) { e.preventDefault();open([single.dataset.id]); }
    if(batch) { e.preventDefault();open(Array.from(document.querySelectorAll('.boxnfe:checked')).map(x=>x.value)); }
    if(settings) { e.preventDefault();openConfig(); }
    if(test) { e.preventDefault();openTest(); }
  });
  byId('bf-mail-close').addEventListener('click',()=>{if(!busy)modal.close();});modal.addEventListener('cancel',e=>{if(busy)e.preventDefault();});
  byId('bf-mail-refresh').addEventListener('click',refresh);byId('bf-mail-submit').addEventListener('click',send);
  byId('bf-mail-format').addEventListener('change',()=>{invalidate();refresh();});
  byId('bf-mail-subject-template').addEventListener('input',invalidate);byId('bf-mail-body-template').addEventListener('input',invalidate);
  modal.addEventListener('close',()=>{revision++;byId('bf-mail-refresh').disabled=false;});
  async function openConfig() {
    config.showModal();byId('bf-template-save').disabled=true;byId('bf-template-defaults').disabled=true;byId('bf-template-status').textContent='Carregando...';
    try { await bootstrap('template_configuration');byId('bf-template-defaults').disabled=false;byId('bf-template-subject').value=boot.template.subject;byId('bf-template-body').value=boot.template.body;byId('bf-template-logo').checked=!!boot.template.include_logo;byId('bf-template-logo-info').textContent=boot.logo_available?'Logo do MK-Auth disponivel para inclusao na mensagem.':'Logo nao localizada no MK-Auth. Cadastre a logo ou desative sua inclusao.';byId('bf-template-save').disabled=!boot.can_configure;byId('bf-template-status').textContent=boot.can_configure?'':'Seu usuário pode consultar, mas não alterar esta configuração.'; } catch(e) { byId('bf-template-status').textContent=e.message; }
  }
  byId('bf-template-close').addEventListener('click',()=>config.close());
  byId('bf-template-defaults').addEventListener('click',()=>{if(boot){byId('bf-template-subject').value=boot.defaults.subject;byId('bf-template-body').value=boot.defaults.body;byId('bf-template-logo').checked=!!boot.defaults.include_logo;}});
  byId('bf-template-save').addEventListener('click',async()=>{
    const button=byId('bf-template-save');button.disabled=true;
    try { const value=await request({action:'save_template',template:{subject:byId('bf-template-subject').value,body:byId('bf-template-body').value,include_logo:byId('bf-template-logo').checked}});boot.template=value.template;byId('bf-template-status').textContent='Modelo salvo. Será usado nos próximos envios.'; } catch(e) { byId('bf-template-status').textContent=e.message; } finally {button.disabled=!boot?.can_configure;}
  });
  async function openTest() {
    if(testModal.open || testing)return;
    testModal.showModal();byId('bf-test-send').disabled=true;byId('bf-test-from').value='';byId('bf-test-status').textContent='Carregando remetente...';
    try{await bootstrap();if(!testModal.open)return;byId('bf-test-from').value=boot.sender.name+' <'+boot.sender.email+'> ('+boot.sender.transport+')';byId('bf-test-status').textContent='';byId('bf-test-send').disabled=false;byId('bf-test-recipient').focus();}
    catch(e){byId('bf-test-status').textContent=e.message;}
  }
  byId('bf-test-close').addEventListener('click',()=>{if(!testing)testModal.close();});
  let testing=false;
  byId('bf-test-send').addEventListener('click',async()=>{
    if(testing || !boot)return;
    const input=byId('bf-test-recipient'),status=byId('bf-test-status'),button=byId('bf-test-send');
    if(!input.value.trim() || !input.checkValidity()){status.textContent='Informe um e-mail de teste v\u00e1lido.';input.focus();return;}
    testing=true;button.disabled=true;input.disabled=true;byId('bf-test-logo').disabled=true;byId('bf-test-close').disabled=true;status.textContent='Enviando teste...';
    try{await bootstrap();byId('bf-test-from').value=boot.sender.name+' <'+boot.sender.email+'> ('+boot.sender.transport+')';const value=await request({action:'test_smtp',id:boot.test_id,recipient:input.value.trim(),include_logo:byId('bf-test-logo').checked});status.textContent='Teste aceito pelo SMTP para '+value.result.recipient+' via '+value.result.transport+'. Confira a caixa de entrada e o spam.';}
    catch(e){status.textContent=e.message+' N\u00e3o houve reenvio autom\u00e1tico.';}
    finally{testing=false;button.disabled=false;input.disabled=false;byId('bf-test-logo').disabled=false;byId('bf-test-close').disabled=false;}
  });
  testModal.addEventListener('cancel',e=>{if(testing)e.preventDefault();});
})();
