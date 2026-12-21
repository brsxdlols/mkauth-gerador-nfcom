(() => {
 'use strict';
 const base=new URL('.',document.currentScript.src);
 const start=()=>{
  if(window.VpsNfcom)return;
  document.body.classList.add('vps-nfcom');
  let toastTimer;
  function notify(text){let el=document.querySelector('.vps-toast');if(!el){el=document.createElement('div');el.className='vps-toast';el.setAttribute('role','alert');document.body.append(el);}el.textContent=text;clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.remove(),6500);}
  function makeDialog(id,compact){
   const dialog=document.createElement('dialog');dialog.id=id;dialog.className='vps-frame-dialog'+(compact?' vps-frame-config':'');dialog.setAttribute('aria-labelledby',id+'-title');
   const header=document.createElement('div');header.className='vps-frame-head';const heading=document.createElement('div');heading.className='vps-frame-heading';
   const title=document.createElement('h2');title.id=id+'-title';const subtitle=document.createElement('p');heading.append(title,subtitle);
   const controls=document.createElement('div');controls.className='vps-frame-controls';
   const print=document.createElement('button');print.type='button';print.className='vps-button vps-button-primary';print.textContent='Imprimir';
   const download=document.createElement('button');download.type='button';download.className='vps-button';download.textContent='Baixar PDF';
   const external=document.createElement('a');external.className='vps-button';external.textContent='Abrir em outra aba';external.target='_blank';external.rel='noopener';
   const close=document.createElement('button');close.type='button';close.className='vps-frame-close';close.textContent='×';close.setAttribute('aria-label','Fechar');controls.append(print,download,external,close);header.append(heading,controls);
   const content=document.createElement('div');content.className='vps-frame-content';const frame=document.createElement('iframe');frame.name=id+'-frame';frame.title='Conteúdo da nota';
   const loading=document.createElement('div');loading.className='vps-frame-loading';const spinner=document.createElement('span');spinner.className='vps-spinner';spinner.setAttribute('aria-hidden','true');const message=document.createElement('span');message.textContent='Carregando...';loading.append(spinner,message);content.append(frame,loading);dialog.append(header,content);document.body.append(dialog);
   const state={dialog,frame,title,subtitle,print,download,external,loading,context:null};
   close.addEventListener('click',()=>dialog.close());dialog.addEventListener('close',()=>{state.context=null;frame.src='about:blank';});
   print.addEventListener('click',()=>{const request=state.context?.printRequest;if(request)submit(request.url,{...request.fields,print:'1'},'_blank');});
   download.addEventListener('click',()=>{if(state.context?.download)submit(state.context.download.url,state.context.download.fields,'_blank');});
   frame.addEventListener('load',()=>{
    if(!state.context)return;
    let doc;try{doc=frame.contentDocument;if(!doc||doc.location.href==='about:blank')return;}catch{return;}
    loading.hidden=true;
    if(state.context.kind==='document'){
     const valid=!!doc.querySelector('.moc-document,.header-main');print.disabled=!valid;
    }else if(state.context.kind==='native'){
     const style=doc.createElement('style');style.textContent='body{font:14px Arial!important;background:#fff!important;color:#29425d!important;margin:0!important}.hero.is-danger{background:#fff0f2!important;color:#a52e43!important;border-bottom:1px solid #f1c5ce}.hero-body{padding:22px!important}.hero .title{font-size:24px!important;color:#a52e43!important}.hero .subtitle{font-size:13px!important;color:#925466!important;overflow-wrap:anywhere}.container{max-width:100%!important;padding:18px!important}.label{font-size:13px!important;color:#365573!important}.input,.textarea{border-radius:7px!important;border-color:#cddbea!important;font-size:14px!important}.button{border-radius:7px!important;font-size:13px!important}';doc.head.append(style);
    }
   });
   return state;
  }
  const documentModal=makeDialog('vps-document-modal',false),settingsModal=makeDialog('vps-settings-modal',true);
  function submit(url,fields,target){const form=document.createElement('form');form.method='POST';form.action=url;form.target=target;form.style.display='none';for(const [key,values] of Object.entries(fields)){for(const value of Array.isArray(values)?values:[values]){const input=document.createElement('input');input.type='hidden';input.name=key;input.value=String(value);form.append(input);}}document.body.append(form);form.submit();form.remove();}
  function open(state,title,context){state.context=context;state.title.textContent=title;state.subtitle.textContent=context.kind==='document'?'DANFE-COM · dados do XML autorizado':context.kind==='settings'?'VPSCloud · preferência de impressão do addon':'Tela nativa do MK-Auth';state.print.hidden=context.kind!=='document';state.print.disabled=true;state.download.hidden=!context.download;state.external.hidden=!context.href;if(context.href)state.external.href=context.href;state.loading.hidden=false;if(!state.dialog.open)state.dialog.showModal();}
  function documentFor(ids,autoPrint=false){
   if(!ids.length||ids.length>50||ids.some(id=>!/^[a-f0-9-]{36}$/i.test(id))){notify('Selecione entre 1 e 50 notas concluídas da página.');return;}
   const url=new URL('print_xml.php',base).href;
   if(autoPrint){submit(url,{'nfcom[]':ids,print:'1'},'_blank');return;}
   open(documentModal,ids.length===1?'Visualizar NFCom':'Visualizar lote · '+ids.length+' notas',{kind:'document',printRequest:{url,fields:{'nfcom[]':ids}},download:{url,fields:{'nfcom[]':ids,download:'1'}}});
   submit(url,{'nfcom[]':ids,embedded:'1'},documentModal.frame.name);
  }
  function previewModel(fields){const url=new URL('nfcom_print_config_api.php',base).href;open(documentModal,'Prévia do modelo DANFE-COM',{kind:'document',printRequest:{url,fields:{...fields,view:'html'}},download:{url,fields:{...fields,view:'pdf',download:'1'}}});submit(url,{...fields,view:'html',embedded:'1'},documentModal.frame.name);}
  function showSettings(){const url=new URL('nfcom_print_settings.php?embedded=1',base).href;open(settingsModal,'Modelo DANFE-COM',{kind:'settings'});settingsModal.frame.src=url;}
  function nativePage(url,title){const u=new URL(url,location.href);if(u.origin!==location.origin)return;open(documentModal,title,{kind:'native',href:u.href});documentModal.frame.src=u.href;}
  window.VpsNfcom={previewModel,showSettings,documentFor};
  const header=document.querySelector('.vps-header-actions'),tools=document.querySelector('.bf-nfcom-tools');
  if(header&&tools){header.querySelector('.vps-model-link')?.remove();header.append(tools);}
  const hero=document.querySelector('.vps-workspace-head');
  if(hero)document.querySelectorAll('table').forEach(table=>{
   if(!(hero.compareDocumentPosition(table)&Node.DOCUMENT_POSITION_FOLLOWING)||table.closest('dialog'))return;
   table.classList.add('vps-data-table');const wrap=table.parentElement;if(wrap.classList.contains('table-responsive'))wrap.classList.add('vps-table-wrap');
  });
  const list=document.getElementById('lista');
  if(list?.tHead){
   const labels={'NOME - N.RES -[LOGIN]':'Cliente','NOME - N.RESUMIDO - LOGIN':'Cliente','TÍTULO':'Título','VENCIMENTO':'Vencimento','VALOR':'Valor','VALOR PAGO':'Recebido','STATUS':'Situação','NFCom STATUS':'NFCom','NFE STATUS':'NFCom','CADASTRO':'Cadastro'};
   Array.from(list.tHead.rows[0].cells).forEach(cell=>{const old=cell.textContent.replace(/\s+/g,' ').trim();if(labels[old])cell.textContent=labels[old];});
   const headers=Array.from(list.tHead.rows[0].cells).map(cell=>cell.textContent.trim());
   Array.from(list.tBodies).forEach(body=>Array.from(body.rows).forEach(row=>{
    if(row.cells.length!==headers.length)return;Array.from(row.cells).forEach((cell,i)=>cell.dataset.label=headers[i]);
    const customer=row.cells[1];const print=customer.querySelector('.btn-nfcom-single[data-action="print_xml.php"]:not([data-download])');
    if(!print||customer.querySelector('.vps-preview-note'))return;
    const group=print.closest('.bf-nfcom-row-actions');if(!group)return;
    const primary=document.createElement('div');primary.className='bf-nfcom-row-actions vps-row-primary';const view=document.createElement('button');view.type='button';view.className='btn btn-link vps-preview-note';view.dataset.id=print.dataset.id;view.textContent='Visualizar';primary.append(view);
    const pdf=group.querySelector('[data-download="1"]'),email=group.querySelector('.bf-nfcom-email');primary.append(print);if(pdf)primary.append(pdf);if(email)primary.append(email);
    const more=document.createElement('details');more.className='vps-row-more';const summary=document.createElement('summary');summary.textContent='Informações, XML e outras ações';group.before(primary,more);more.append(summary,group);
    const first=customer.querySelector('.bf-nfcom-row-actions');if(first!==primary)first?.classList.add('vps-row-customer-links');
    const short=customer.querySelector('small'),name=customer.querySelector('strong');if(short&&name&&short.textContent.trim()===name.textContent.trim()){short.hidden=true;if(short.nextElementSibling?.tagName==='BR')short.nextElementSibling.hidden=true;}
   }));list.classList.add('bf-mobile-records');
  }
  const batch=document.querySelector('.btn-nfcom-action')?.closest('.container-fluid');let selection;
  if(batch){batch.classList.add('vps-batchbar');selection=document.createElement('span');selection.className='vps-selection-count';selection.setAttribute('aria-live','polite');batch.prepend(selection);}
  const updateCount=()=>{if(selection)selection.textContent=document.querySelectorAll('.boxnfe:checked').length+' nota(s) selecionada(s) nesta página';};document.addEventListener('change',updateCount);updateCount();
  document.addEventListener('click',event=>{
   const target=event.target.closest('a,button');if(!target)return;
   const isModel=target.matches('a')&&new URL(target.href,location.href).pathname.endsWith('/nfcom_print_settings.php');
   const action=target.dataset.action||'';
   if(isModel){event.preventDefault();event.stopImmediatePropagation();showSettings();return;}
   if(target.matches('.vps-preview-note')||((target.matches('.btn-nfcom-single,.btn-nfcom-action'))&&action==='print_xml.php')){
    event.preventDefault();event.stopImmediatePropagation();const ids=target.matches('.btn-nfcom-action')?Array.from(document.querySelectorAll('.boxnfe:checked')).map(el=>el.value):[target.dataset.id];
    if(target.dataset.download==='1'){if(!ids.length||ids.length>50){notify('Selecione entre 1 e 50 notas da página.');return;}submit(new URL('print_xml.php',base).href,{'nfcom[]':ids,download:'1'},'_blank');}
    else documentFor(ids,!target.matches('.vps-preview-note'));return;
   }
   const link=target.matches('a')?target.href:action;if(!link)return;const url=new URL(link,location.href);
   if(url.origin===location.origin&&['/admin/nfcom_cancelar.hhvm','/admin/nfcom_info.hhvm','/admin/titulo_info.hhvm'].includes(url.pathname)){
    event.preventDefault();event.stopImmediatePropagation();nativePage(url.href,url.pathname.includes('cancelar')?'Cancelamento de NFCom':url.pathname.includes('titulo')?'Informações do título':'Informações da NFCom');
   }
  },true);
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
