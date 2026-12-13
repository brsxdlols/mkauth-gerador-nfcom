(() => {
'use strict';
if(!/\/conf_email_serv\.hhvm$/.test(location.pathname))return;
const start=async()=>{
if(document.getElementById('bf-native-smtp-test'))return;
const client=document.querySelector('select[name="client_smtp"]') || Array.from(document.querySelectorAll('select')).find(el=>Array.from(el.options).some(x=>x.value==='mutt')&&Array.from(el.options).some(x=>x.value==='php'));
if(client && !document.getElementById('bf-mail-client-help')){
  const note=document.createElement('p');note.id='bf-mail-client-help';note.style.cssText='display:block;white-space:normal;max-width:100%;margin:10px 0 16px;padding:12px;border-left:3px solid #168de2;background:#f1f7fd;color:#243247;font-size:14px;line-height:1.5;overflow-wrap:anywhere';
  note.textContent='Recomendamos PHPMailer para os envios do gerador NFCom com a logo do provedor no corpo do e-mail. Com Mutt, a logo segue como anexo. Após selecionar, clique em Gravar e use Enviar e-mail de teste para validar.';
  (client.closest('.select')||client).insertAdjacentElement('afterend',note);
  client.setAttribute('aria-describedby',[client.getAttribute('aria-describedby'),note.id].filter(Boolean).join(' '));
}
const box=document.createElement('section');box.id='bf-native-smtp-test';box.style.cssText='max-width:900px;margin:24px auto;padding:20px;border:1px solid #ccd7e5;border-radius:8px;background:#fff';
const style=document.createElement('style');style.textContent=`
#bf-native-smtp-test{box-sizing:border-box;width:100%;max-width:none;margin:0;padding:24px 0 0;background:transparent;border:0;border-top:1px solid #d7e0eb;border-radius:0;font-family:Arial,sans-serif;color:#243247;text-align:left}
#bf-native-smtp-test h3{font-size:20px;line-height:1.3;margin:0 0 12px;font-weight:600}
#bf-native-smtp-test p{font-size:14px;line-height:1.5;margin:0 0 16px;overflow-wrap:anywhere}
#bf-native-smtp-test label{display:block;margin:0 0 8px;font-size:14px;font-weight:600}
#bf-native-smtp-test input{box-sizing:border-box;display:block;width:100%;height:46px;min-height:46px;padding:10px 12px;border:1px solid #b7c5d6;border-radius:6px;background:#fff;color:#243247;font-size:16px;line-height:24px}
#bf-native-smtp-test button{display:block;appearance:none;-webkit-appearance:none;min-height:44px;padding:11px 18px;margin:16px 0 0;border:0;border-radius:6px;background:#168de2;color:#fff;font-size:15px;font-weight:600;line-height:22px;cursor:pointer}
#bf-native-smtp-test button:disabled{opacity:.65;cursor:wait}
#bf-native-smtp-test [role=status]:not(:empty){padding:12px;margin:16px 0 0;border:1px solid currentColor;border-radius:6px;font-size:14px}
@media(max-width:600px){#bf-native-smtp-test{padding:18px 0 0;width:100%}#bf-native-smtp-test button{width:100%}}
`;document.head.append(style);box.removeAttribute('style');
const title=document.createElement('h3');title.textContent='Enviar e-mail de teste';
const hint=document.createElement('p');hint.textContent='Para validar ao gravar, informe um destinatário de teste. Será enviada uma mensagem pelo cliente selecionado, usando a configuração salva.';
const sender=document.createElement('p');
const label=document.createElement('label');label.textContent='Destinatário do teste';label.htmlFor='bf-native-test-to';
const input=document.createElement('input');input.id=label.htmlFor;input.type='email';input.setAttribute('form','bf-smtp-test-only');input.className='form-control';input.placeholder='email@exemplo.com';
const button=document.createElement('button');button.type='button';button.className='btn btn-primary';button.textContent='Enviar e-mail de teste';
const result=document.createElement('p');result.setAttribute('role','status');
box.append(title,hint,sender,label,input,button,result);
const form=client?.closest('form') || document.querySelector('form');
if(form){const row=document.createElement('div');row.className='field is-horizontal';row.style.marginTop='24px';const spacer=document.createElement('div');spacer.className='field-label';spacer.setAttribute('aria-hidden','true');const body=document.createElement('div');body.className='field-body';body.style.minWidth='0';body.append(box);row.append(spacer,body);form.append(row);}else document.body.append(box);
const testForm=document.createElement('form');testForm.id='bf-smtp-test-only';document.body.append(testForm);
const api='/admin/addons/gerador_nf_dici/nfcom_mail_api.php';
async function request(data){const response=await fetch(api,data?{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}:{credentials:'same-origin',cache:'no-store'});let value;try{value=await response.json();}catch{throw Error('Sessão expirada. Entre novamente no painel.');}if(!response.ok)throw Error(value.error||value.result?.error||'Falha ao testar o SMTP.');return value;}
const saveDialog=document.createElement('dialog');saveDialog.id='bf-smtp-save-modal';saveDialog.style.cssText='box-sizing:border-box;width:560px;max-width:94vw;max-height:85vh;overflow:auto;border:1px solid #d7e0eb;border-radius:12px;padding:22px;color:#243247;background:#fff;font:16px Arial,sans-serif';
const saveTitle=document.createElement('h3');saveTitle.textContent='Validar envio pelo cliente selecionado';saveTitle.style.marginTop='0';
const saveStatus=document.createElement('p');saveStatus.setAttribute('role','status');saveStatus.style.cssText='line-height:1.5;overflow-wrap:anywhere';
const saveFrom=document.createElement('p');saveFrom.style.cssText='line-height:1.5;overflow-wrap:anywhere';
const steps=document.createElement('ul');steps.style.cssText='padding-left:20px;line-height:1.7';
const saveLabel=document.createElement('label');saveLabel.textContent='Destinatário para receber o teste';saveLabel.htmlFor='bf-save-test-to';saveLabel.style.display='block';
const saveTo=document.createElement('input');saveTo.id=saveLabel.htmlFor;saveTo.type='email';saveTo.required=true;saveTo.style.cssText='box-sizing:border-box;width:100%;min-height:44px;font:16px Arial;padding:10px;border:1px solid #b7c5d6;border-radius:6px;margin:8px 0 12px';
const saveSend=document.createElement('button');saveSend.type='button';saveSend.textContent='Enviar teste';
const close=document.createElement('button');close.type='button';close.textContent='Fechar';
for(const el of [saveSend,close])el.style.cssText='padding:10px 20px;margin:0 8px 0 0;border:0;border-radius:6px;background:#168de2;color:white;font-size:16px';
close.addEventListener('click',()=>saveDialog.close());saveDialog.append(saveTitle,saveStatus,saveFrom,steps,saveLabel,saveTo,saveSend,close);document.body.append(saveDialog);
let saving=false,saveContext=null;saveDialog.addEventListener('cancel',e=>{if(saving)e.preventDefault();});
async function sendSavedTest(){
  if(!saveContext||saveContext.used)return;
  if(!saveTo.value.trim()||!saveTo.checkValidity()){saveStatus.textContent='Configuração salva. Informe um destinatário válido para testar o envio por '+saveContext.sender.transport+'.';saveTo.focus();return;}
  saving=true;saveContext.used=true;saveSend.disabled=true;saveTo.disabled=true;close.disabled=true;saveStatus.style.color='#243247';
  saveStatus.textContent='Enviando a mensagem de teste por '+saveContext.sender.transport+'...';
  try{
    const sent=await request({action:'test_smtp',id:saveContext.test_id,csrf:saveContext.csrf,recipient:saveTo.value.trim(),include_logo:false});
    const item=document.createElement('li');item.textContent='✓ '+sent.result.transport+' confirmou o envio ao SMTP.';steps.append(item);
    saveStatus.textContent='Sucesso: teste enviado via '+sent.result.transport+' para '+sent.result.recipient+'. Confira a caixa de entrada e o spam para confirmar a entrega.';saveStatus.style.color='#137333';
  }catch(e){saveStatus.textContent='Configuração salva, mas o cliente não confirmou o teste: '+e.message+' Não houve troca de cliente nem reenvio automático.';saveStatus.style.color='#b42318';}
  finally{saving=false;close.disabled=false;result.textContent=saveStatus.textContent;result.style.color=saveStatus.style.color;}
}
saveSend.addEventListener('click',sendSavedTest);
if(form && /\/executar_email\.hhvm$/.test(new URL(form.action,location.href).pathname))form.addEventListener('submit',async event=>{
  event.preventDefault();if(saving)return;if(!form.reportValidity())return;
  const payload=new FormData(form);if(event.submitter?.name)payload.set(event.submitter.name,event.submitter.value);else payload.set('btn_gravar','Gravar');
  const expected={};for(const key of ['client_smtp','realname','end_email','servidor_email','usuario_email','porta_email'])expected[key]=String(payload.get(key)||'');expected.tls_email=payload.get('tls_email')==='yes'?'yes':'no';
  const controls=Array.from(form.querySelectorAll('input,select,textarea,button')).filter(el=>!el.disabled);
  saveTo.value=input.value.trim();saveContext=null;saveFrom.textContent='';saveSend.disabled=true;saveTo.disabled=true;saveLabel.hidden=false;saveTo.hidden=false;saveSend.hidden=false;
  saving=true;controls.forEach(el=>el.disabled=true);close.disabled=true;steps.replaceChildren();saveStatus.style.color='#243247';saveStatus.textContent='Salvando a configuração no MK-Auth...';saveDialog.showModal();
  try{
    if(!crypto.subtle)throw Error('A validação automática exige acesso HTTPS ao painel.');
    const hash=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(String(payload.get('senha_email')||'')));expected.password_hash=Array.from(new Uint8Array(hash)).map(x=>x.toString(16).padStart(2,'0')).join('');
    const saved=await fetch(form.action,{method:'POST',credentials:'same-origin',body:payload});if(!saved.ok)throw Error('O MK-Auth não confirmou o salvamento. HTTP '+saved.status+'.');await saved.text();
    saveStatus.textContent='Conferindo a configuração salva e o cliente selecionado...';
    const response=await fetch(api+'?scope=smtp_configuration',{credentials:'same-origin',cache:'no-store'});let token;try{token=await response.json();}catch{throw Error('Sessão expirada. Entre novamente no painel.');}if(!response.ok)throw Error(token.error||'Não foi possível validar a configuração.');
    const confirmed=await request({action:'confirm_smtp_saved',csrf:token.csrf,expected});
    const item=document.createElement('li');item.textContent='✓ Configuração salva e conferida.';steps.append(item);
    if(!confirmed.enabled){saveStatus.textContent=confirmed.message;saveLabel.hidden=true;saveTo.hidden=true;saveSend.hidden=true;return;}
    saveContext={...confirmed,csrf:token.csrf,used:false};saveFrom.textContent='Cliente: '+confirmed.sender.transport+' · Remetente: '+confirmed.sender.name+' <'+confirmed.sender.email+'>';
    if(!confirmed.can_test){saveStatus.textContent='Configuração salva. Seu usuário não possui permissão nativa de envio de mensagens.';return;}
    saveTo.disabled=false;saveSend.disabled=false;saveSend.textContent='Enviar teste via '+confirmed.sender.transport;
    saveStatus.textContent='Configuração salva. Informe o destinatário para enviar uma mensagem de teste por '+confirmed.sender.transport+'.';
    if(saveTo.value.trim()&&saveTo.checkValidity())await sendSavedTest();else saveTo.focus();
  }catch(e){saveStatus.textContent=e.message;saveStatus.style.color='#b42318';}
  finally{saving=false;controls.forEach(el=>el.disabled=false);close.disabled=false;}
});
button.addEventListener('click',async()=>{
if(!input.value.trim()||!input.checkValidity()){result.textContent='Informe um destinatário válido.';input.focus();return;}
button.disabled=true;input.disabled=true;result.style.color='#465b73';result.textContent='Enviando teste...';
try{const boot=await request();sender.textContent='Remetente: '+boot.sender.name+' <'+boot.sender.email+'> ('+boot.sender.transport+')';const sent=await request({action:'test_smtp',id:boot.test_id,csrf:boot.csrf,recipient:input.value.trim(),include_logo:false});result.textContent='Sucesso: e-mail aceito pelo servidor SMTP para '+input.value.trim()+' via '+sent.result.transport+'. Confira a caixa de entrada e o spam.';result.style.color='#137333';}
catch(e){result.textContent=e.message;result.style.color='#b42318';}
finally{button.disabled=false;input.disabled=false;}
});
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
