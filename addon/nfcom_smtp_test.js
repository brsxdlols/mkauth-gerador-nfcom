(() => {
'use strict';
if(!/\/conf_email_serv\.hhvm$/.test(location.pathname))return;
const start=async()=>{
if(document.getElementById('bf-native-smtp-test'))return;
const box=document.createElement('section');box.id='bf-native-smtp-test';box.style.cssText='max-width:900px;margin:24px auto;padding:20px;border:1px solid #ccd7e5;border-radius:8px;background:#fff';
const title=document.createElement('h3');title.textContent='Enviar e-mail de teste';
const hint=document.createElement('p');hint.textContent='Salve a configuração acima antes de testar. Será usada a configuração salva do MK-Auth.';
const sender=document.createElement('p');
const label=document.createElement('label');label.textContent='Destinatário do teste';label.htmlFor='bf-native-test-to';
const input=document.createElement('input');input.id=label.htmlFor;input.type='email';input.className='form-control';input.placeholder='email@exemplo.com';
const button=document.createElement('button');button.type='button';button.className='btn btn-primary';button.style.marginTop='10px';button.textContent='Enviar e-mail de teste';
const result=document.createElement('p');result.setAttribute('role','status');
box.append(title,hint,sender,label,input,button,result);
(document.querySelector('form')?.parentElement || document.body).append(box);
const api='/admin/addons/gerador_nf_dici/nfcom_mail_api.php';
async function request(data){const response=await fetch(api,data?{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}:{credentials:'same-origin',cache:'no-store'});let value;try{value=await response.json();}catch{throw Error('Sessão expirada. Entre novamente no painel.');}if(!response.ok)throw Error(value.error||value.result?.error||'Falha ao testar o SMTP.');return value;}
button.addEventListener('click',async()=>{
if(!input.value.trim()||!input.checkValidity()){result.textContent='Informe um destinatário válido.';input.focus();return;}
button.disabled=true;input.disabled=true;result.textContent='Enviando teste...';
try{const boot=await request();sender.textContent='Remetente: '+boot.sender.name+' <'+boot.sender.email+'>';await request({action:'test_smtp',id:boot.test_id,csrf:boot.csrf,recipient:input.value.trim(),include_logo:false});result.textContent='Sucesso: e-mail aceito pelo servidor SMTP para '+input.value.trim()+'. Confira a caixa de entrada e o spam.';result.style.color='#137333';}
catch(e){result.textContent=e.message;result.style.color='#b42318';}
finally{button.disabled=false;input.disabled=false;}
});
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
