(() => {
'use strict';if(!/\/(conf_nfcom\.hhvm|nfcom_print_settings\.php)$/.test(location.pathname))return;
const start=async()=>{
 if(document.getElementById('bf-nfcom-print-settings'))return;
 const section=document.createElement('section');section.id='bf-nfcom-print-settings';section.style.cssText='scroll-margin-top:80px;margin:24px 0;padding:20px 0;border-top:1px solid #bdcdd9;font:15px Arial;line-height:1.5;color:#243247';
 const title=document.createElement('h3');title.textContent='Modelo do DANFE-COM — addon NFCom/DICI';title.style.cssText='font-size:20px;margin:0 0 12px';
 const info=document.createElement('p');info.textContent='Escolha o modelo usado na impressão, download e PDF enviado pelo addon. Os modelos originais e as opções nativas de emissão do MK-Auth são preservados.';
 const label=document.createElement('label');label.textContent='Modelo de impressão do addon';label.htmlFor='bf-nfcom-layout';label.style.display='block';
 const select=document.createElement('select');select.id=label.htmlFor;select.style.cssText='width:100%;box-sizing:border-box;min-height:44px;padding:8px;font-size:16px;margin:8px 0 12px';
 for(const [value,text] of [['classic','Modelo atual do addon'],['moc','Novo DANFE-COM — MOC, com cobrança quando disponível']]){const option=document.createElement('option');option.value=value;option.textContent=text;select.append(option);}
 const help=document.createElement('p');help.textContent='O novo modelo organiza identificação, itens e tributos a partir do XML autorizado. Boleto/Pix aparecem somente quando há dados existentes e reconhecidos; não gera uma nova cobrança.';
 const button=document.createElement('button');button.type='button';button.textContent='Salvar modelo do addon';button.style.cssText='padding:11px 18px;border:0;border-radius:6px;background:#168de2;color:white;font-size:16px';
 const preview=document.createElement('button');preview.type='button';preview.textContent='Pré-visualizar modelo';preview.style.cssText='padding:11px 18px;border:1px solid #168de2;border-radius:6px;background:white;color:#1469ab;font-size:16px';
 const numberLabel=document.createElement('label');numberLabel.htmlFor='bf-nfcom-preview-number';numberLabel.textContent='Número da NFCom para prévia (opcional)';numberLabel.style.display='block';
 const number=document.createElement('input');number.id=numberLabel.htmlFor;number.type='text';number.inputMode='numeric';number.pattern='[0-9]*';number.maxLength=12;number.placeholder='Em branco: última nota concluída';number.style.cssText='width:100%;box-sizing:border-box;min-height:44px;padding:8px;font-size:16px;margin:8px 0';
 const previewHelp=document.createElement('p');previewHelp.textContent='Confira a nota no modal antes de salvar. A prévia usa uma NFCom já autorizada.';previewHelp.style.cssText='font-size:13px;margin:6px 0 12px';
 const actions=document.createElement('div');actions.style.cssText='display:flex;gap:10px;flex-wrap:wrap';actions.append(preview,button);
 const result=document.createElement('p');result.setAttribute('role','status');section.append(title,info,label,select,help,numberLabel,number,previewHelp,actions,result);
 const form=document.querySelector('form[action*="executar_nfcom"]')||document.querySelector('form');
 const mount=document.getElementById('bf-nfcom-print-mount');
 if(mount){mount.append(section);}else if(form){const row=document.createElement('div');row.className='field is-horizontal';const spacer=document.createElement('div');spacer.className='field-label';const body=document.createElement('div');body.className='field-body';body.style.minWidth='0';body.append(section);row.append(spacer,body);form.append(row);}else document.body.append(section);
 if(location.hash==='#bf-nfcom-print-settings')section.scrollIntoView({block:'start'});
 const api='/admin/addons/gerador_nf_dici/nfcom_print_config_api.php';let state=null;select.disabled=true;button.disabled=true;preview.disabled=true;result.textContent='Carregando modelo...';
 async function request(data){const response=await fetch(api,data?{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}:{credentials:'same-origin',cache:'no-store'});let value;try{value=await response.json();}catch{throw Error('Sessão expirada. Entre novamente no painel.');}if(!response.ok)throw Error(value.error||'Falha ao configurar o modelo.');return value;}
 try{state=await request();select.value=state.layout;select.disabled=false;button.disabled=false;preview.disabled=false;result.textContent='Modelo atual: '+select.options[select.selectedIndex].text;}catch(e){result.textContent=e.message;}
 preview.addEventListener('click',()=>{
  if(!state)return;
  if(!/^\d{0,12}$/.test(number.value.trim())){result.textContent='Informe somente o número da NFCom.';number.focus();return;}
  const fields={action:'preview',csrf:state.csrf,layout:select.value,number:number.value.trim()};
  try{
   const host=window.parent!==window&&window.parent.VpsNfcom?window.parent:window;
   if(host.VpsNfcom){host.VpsNfcom.previewModel(fields);result.textContent='Prévia aberta. Salve o modelo quando concluir a conferência.';return;}
  }catch{}
  const form=document.createElement('form');form.method='POST';form.action=api;form.target='_blank';form.style.display='none';
  for(const [name,value] of Object.entries({action:'preview',csrf:state.csrf,layout:select.value,number:number.value.trim()})){const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.append(input);}
  document.body.append(form);form.submit();form.remove();result.style.color='#243247';result.textContent='Prévia aberta em outra aba. O modelo salvo permanece inalterado.';
 });
 button.addEventListener('click',async()=>{if(!state)return;button.disabled=true;select.disabled=true;try{const saved=await request({csrf:state.csrf,layout:select.value});state.layout=saved.layout;result.textContent=saved.message;result.style.color='#137333';}catch(e){result.textContent=e.message;result.style.color='#b42318';}finally{button.disabled=false;select.disabled=false;}});
};if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
