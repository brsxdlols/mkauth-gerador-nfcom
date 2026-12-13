(() => {
'use strict';
if(!/\/conf_email_serv\.hhvm$/.test(location.pathname))return;
const start=async()=>{
if(document.getElementById('bf-native-smtp-test'))return;
const box=document.createElement('section');box.id='bf-native-smtp-test';box.style.cssText='max-width:900px;margin:24px auto;padding:20px;border:1px solid #ccd7e5;border-radius:8px;background:#fff';
const style=document.createElement('style');style.textContent=`
#bf-native-smtp-test{box-sizing:border-box;width:calc(100% - 32px);max-width:900px;margin:24px auto;padding:24px;background:#fff;border:1px solid #d7e0eb;border-radius:12px;font-family:Arial,sans-serif;color:#243247;text-align:left}
#bf-native-smtp-test h3{font-size:20px;line-height:1.3;margin:0 0 12px;font-weight:600}
#bf-native-smtp-test p{font-size:14px;line-height:1.5;margin:0 0 16px;overflow-wrap:anywhere}
#bf-native-smtp-test label{display:block;margin:0 0 8px;font-size:14px;font-weight:600}
#bf-native-smtp-test input{box-sizing:border-box;display:block;width:100%;height:46px;min-height:46px;padding:10px 12px;border:1px solid #b7c5d6;border-radius:6px;background:#fff;color:#243247;font-size:16px;line-height:24px}
#bf-native-smtp-test button{display:block;appearance:none;-webkit-appearance:none;min-height:44px;padding:11px 18px;margin:16px 0 0;border:0;border-radius:6px;background:#168de2;color:#fff;font-size:15px;font-weight:600;line-height:22px;cursor:pointer}
#bf-native-smtp-test button:disabled{opacity:.65;cursor:wait}
#bf-native-smtp-test [role=status]:not(:empty){padding:12px;margin:16px 0 0;border:1px solid currentColor;border-radius:6px;font-size:14px}
@media(max-width:600px){#bf-native-smtp-test{padding:18px;width:calc(100% - 24px)}#bf-native-smtp-test button{width:100%}}
`;document.head.append(style);box.removeAttribute('style');
const title=document.createElement('h3');title.textContent='Enviar e-mail de teste';
const hint=document.createElement('p');hint.textContent='Salve a configuração acima antes de testar. Será usada a configuração salva do MK-Auth.';
const sender=document.createElement('p');
const label=document.createElement('label');label.textContent='Destinatário do teste';label.htmlFor='bf-native-test-to';
const input=document.createElement('input');input.id=label.htmlFor;input.type='email';input.className='form-control';input.placeholder='email@exemplo.com';
const button=document.createElement('button');button.type='button';button.className='btn btn-primary';button.textContent='Enviar e-mail de teste';
const result=document.createElement('p');result.setAttribute('role','status');
box.append(title,hint,sender,label,input,button,result);
(document.querySelector('form')?.parentElement || document.body).append(box);
const api='/admin/addons/gerador_nf_dici/nfcom_mail_api.php';
async function request(data){const response=await fetch(api,data?{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}:{credentials:'same-origin',cache:'no-store'});let value;try{value=await response.json();}catch{throw Error('Sessão expirada. Entre novamente no painel.');}if(!response.ok)throw Error(value.error||value.result?.error||'Falha ao testar o SMTP.');return value;}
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
